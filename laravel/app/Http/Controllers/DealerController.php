<?php
namespace App\Http\Controllers;
use App\Http\Requests\StorePriceRequest;
use App\Mail\DealerRequestMail;
use App\Models\Lead;
use App\Models\LeadRecipient;
use App\Support\MailRetry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
class DealerController extends Controller
{
    public function create(): View
    {
        return view('dealer.create');
    }
    public function store(StorePriceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $name = trim((string) ($data['organization_name'] ?? ''));
        if ($name === '') {
            $name = 'Без названия';
        }
        $lead = Lead::query()->create([
            'type' => 'dealer_request',
            'name' => $name,
            'phone' => $data['phone'],
            'email' => $data['email'] ?? '',
            'inn' => $data['inn'] ?? null,
            'city' => null,
            'comment' => $data['comment'] ?? null,
            'contact_preference' => $data['work_format'] ?? null,
            'status' => 'new',
        ]);
        $recipients = LeadRecipient::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->pluck('email')
            ->filter()
            ->unique()
            ->values()
            ->all();
        if ($recipients === []) {
            $recipients = [config('mail.from.address')];
        }
        dispatch(function () use ($recipients, $lead) {
            MailRetry::send(
                fn () => Mail::to($recipients)->send(new DealerRequestMail($lead)),
                'dealer_request#'.$lead->id,
            );
        })->afterResponse();
        return redirect()
            ->route('dealer.thanks')
            ->with('form_thanks', true);
    }
    public function thanks(Request $request): View|RedirectResponse
    {
        if (! $request->session()->pull('form_thanks')) {
            return redirect()->route('dealer.create');
        }
        return view('dealer.thanks');
    }
}
