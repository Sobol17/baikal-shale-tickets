<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Bookings\Models\Booking;
use App\Modules\Guests\GuestLoginCodes;
use App\Modules\Payments\Actions\CreatePaymentAction;
use App\Modules\Stays\Models\Stay;
use App\Modules\Stays\StayWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GuestController extends Controller
{
    public function sendCode(Request $request, GuestLoginCodes $codes): RedirectResponse|JsonResponse
    {
        $email = strtolower($request->validate(['email' => 'required|email:rfc|max:255'])['email']);
        $codes->send($request->session(), $email);

        if ($request->expectsJson()) {
            return response()->json(['email' => $email]);
        }

        return redirect()->route('guest.login');
    }

    public function verify(Request $request, GuestLoginCodes $codes): RedirectResponse|JsonResponse
    {
        $code = $request->validate(['code' => 'required|digits:6'])['code'];
        $codes->verify($request->session(), (string) $code);

        $intended = $request->session()->pull('guest_return', route('guest.profile'));
        $next = match ($request->input('destination')) {
            'profile' => route('guest.profile'),
            'menu' => route('guest.menu'),
            default => $intended,
        };

        return $request->expectsJson() ? response()->json(['next' => $next]) : redirect($next);
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['guest_email', 'guest_return', 'guest_challenge']);
        $request->session()->regenerate(true);

        return redirect()->route('home');
    }

    public function index(Request $request): View
    {
        $email = $request->session()->get('guest_email');
        $archive = $request->boolean('archive');
        $bookings = Booking::whereRaw('lower(customer_email) = ?', [$email])->with('excursion', 'stay')
            ->where(function ($q) use ($archive) {
                if ($archive) {
                    $q->whereDate('excursion_date', '<', today('Asia/Irkutsk'))->orWhere('status', 'cancelled');
                } else {
                    $q->whereDate('excursion_date', '>=', today('Asia/Irkutsk'))->where('status', '!=', 'cancelled');
                }
            })->orderBy('excursion_date', $archive ? 'desc' : 'asc')->paginate(20)->withQueryString();
        $manual = Stay::where('source', 'manual')->whereRaw('lower(email) = ?', [$email])->with('terms.rooms')
            ->get()->filter(fn (Stay $stay) => $stay->isArchived() === $archive);

        return view('guest.bookings', compact('bookings', 'manual', 'archive'));
    }

    public function menu(): View
    {
        return view('guest.menu', $this->contactDetails());
    }

    public function profile(): View
    {
        return view('guest.profile', $this->contactDetails());
    }

    private function contactDetails(): array
    {
        $email = session('guest_email');
        $profile = DB::table('guest_profiles')->where('email', $email)->first();
        $buyer = Booking::whereRaw('lower(customer_email) = ?', [$email])->latest('id')->first();
        $manual = Stay::where('source', 'manual')->whereRaw('lower(email) = ?', [$email])->latest('id')->first();

        return [
            'name' => $profile?->name ?? $buyer?->customer_name ?? $manual?->name,
            'phone' => $profile?->phone ?? $buyer?->customer_phone ?? $manual?->phone,
        ];
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        DB::table('guest_profiles')->updateOrInsert(['email' => session('guest_email')], $request->validate(['name' => 'required|string|max:255', 'phone' => 'nullable|string|max:64']));

        return back()->with('status', 'Контактные данные сохранены.');
    }

    public function stay(Stay $stay): View
    {
        $this->ownsStay($stay);

        return view('guest.stay', compact('stay'));
    }

    public function decide(Request $request, Stay $stay, StayWorkflow $workflow): RedirectResponse
    {
        $this->ownsStay($stay);
        $data = $request->validate(['decision' => 'required|in:accept,decline,retry,excursion', 'date' => 'nullable|date_format:Y-m-d', 'terms_id' => 'nullable|integer']);
        $workflow->decide($stay, $data['decision'], $data['date'] ?? null, isset($data['terms_id']) ? (int) $data['terms_id'] : null);

        return $stay->booking ? redirect()->route('bookings.show', $stay->booking) : redirect()->route('guest.stay', $stay);
    }

    private function ownsStay(Stay $stay): void
    {
        abort_unless(strtolower($stay->booking?->customer_email ?? $stay->email ?? '') === session('guest_email'), 404);
    }

    public function pay(Request $request, Booking $booking, CreatePaymentAction $action): RedirectResponse
    {
        abort_unless(strtolower($booking->customer_email) === session('guest_email'), 404);
        $payment = $action->handle($booking, $request->integer('terms_id') ?: null);

        return $payment->payment_url ? redirect()->away($payment->payment_url) : back()->with('status', 'Ссылка временно недоступна. Попробуйте снова.');
    }
}
