<?php

namespace App\Http\Controllers;

use App\Mail\NewsletterConfirm;
use App\Mail\NewsletterMail;
use App\Models\Contact;
use App\Models\Newsletter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/** Pautan emel hanya memaparkan butang. Penapis emel membuka pautan sendiri, jadi GET tidak boleh mengubah apa-apa. */
class NewsletterController extends Controller
{
    /** Tiada apa-apa disimpan sehingga pemilik emel mengesahkan. */
    public function store(Request $request): RedirectResponse
    {
        $back = redirect()->to(url()->previous(route('home')).'#buletin');
        $email = is_string($request->input('buletin_emel')) ? mb_strtolower(trim($request->input('buletin_emel'))) : '';
        $validator = Validator::make(['buletin_emel' => $email], ['buletin_emel' => ['required', 'email:rfc', 'max:150']], ['buletin_emel.*' => 'Masukkan emel yang betul, contohnya nama@contoh.com.']);

        if ($validator->fails()) {
            return $back->withErrors($validator, 'buletin')->withInput(['buletin_emel' => $email]);
        }

        // Medan perangkap, pelanggan sedia ada dan emel baharu mendapat jawapan yang sama,
        // supaya borang ini tidak boleh digunakan untuk menyemak emel orang lain.
        $send = blank($request->input('laman_web'))
            && ! Contact::subscribed()->where('email', $email)->exists()
            && Cache::add('buletin:'.hash('sha256', $email), true, now()->addHour());

        if ($send) {
            Mail::to($email)->queue(new NewsletterConfirm($email));
        }

        return $back->with('buletin', 'Semak emel anda dan tekan butang pengesahan. Semak folder Spam jika ia tidak kelihatan.');
    }

    public function confirm(Request $request): View
    {
        if (! $request->hasValidSignature()) {
            return view('pages.newsletter', ['state' => 'luput']);
        }

        if ($request->isMethod('GET')) {
            return view('pages.newsletter', ['state' => 'sahkan']);
        }

        Contact::firstOrCreate(['email' => Crypt::decryptString((string) $request->query('siapa'))])->subscribe();

        return view('pages.newsletter', ['state' => 'berjaya']);
    }

    public function unsubscribe(Request $request, Contact $contact): View
    {
        if ($request->isMethod('POST')) {
            $contact->unsubscribe();
        }

        return view('pages.newsletter', ['state' => $contact->isSubscribed() ? 'berhenti' : 'dihentikan']);
    }

    public function preview(Newsletter $newsletter): NewsletterMail
    {
        Gate::authorize('view', $newsletter);

        return new NewsletterMail($newsletter);
    }
}
