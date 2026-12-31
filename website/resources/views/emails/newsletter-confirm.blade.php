<x-mail::message preheader="Tekan butang untuk mula menerima buletin.">
# Sahkan langganan anda

Assalamualaikum,

Emel ini dimasukkan ke dalam borang buletin Muara Ilmu. Tekan butang di bawah untuk mula menerima makluman kitab, program dan tulisan terbaru.

<x-mail::button :url="$confirmUrl">
Sahkan langganan
</x-mail::button>

Pautan ini sah selama {{ \App\Mail\NewsletterConfirm::DAYS }} hari. Jika bukan anda yang mengisi borang itu, abaikan emel ini. Emel anda tidak akan disimpan.
</x-mail::message>
