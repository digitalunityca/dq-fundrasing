{{-- One student code's QR, shown in the codes table's "View QR" modal. --}}
<div class="flex flex-col items-center gap-y-3 text-center">
    <img src="data:image/png;base64,{{ $qrCode }}" alt="{{ $student->code }}" class="size-56 rounded-lg ring-1 ring-gray-950/10">
    <div class="font-mono text-2xl font-bold tracking-[0.2em] text-gray-950 dark:text-white">{{ $student->code }}</div>
    <a href="{{ $student->referralUrl() }}" target="_blank" class="text-sm break-all text-primary-600 underline-offset-2 hover:underline dark:text-primary-400">{{ $student->shortLink() }}</a>
</div>
