{{-- Floating WhatsApp chat button, bottom corner of every page (the number is Admin -> Settings -> WhatsApp number; +923261167111 if it is empty). --}}
@php
    $waNumber = preg_replace('/\D/', '', trim((string) setting('whatsapp_number')) ?: '+923261167111');
    $waText = request()->routeIs('checkout.*')
        ? 'Hello LAX Jewellers, I need help with my order at checkout.'
        : 'Hello LAX Jewellers, I would like some help.';
@endphp
<a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode($waText) }}" class="wa-chat" target="_blank" rel="noopener noreferrer" aria-label="Chat with us on WhatsApp" data-wa-chat>
    <svg width="28" height="28" viewBox="0 0 32 32" aria-hidden="true"><path fill="#fff" d="M16.04 3C9.4 3 4 8.38 4 15.02c0 2.12.55 4.19 1.6 6.02L4 29l8.14-1.56a12.02 12.02 0 0 0 3.9.65C22.68 28.09 28 22.7 28 16.05 28 9.4 22.68 3 16.04 3Zm0 22.05c-1.2 0-2.38-.24-3.48-.7l-.5-.2-4.83.93.96-4.7-.22-.53a9.97 9.97 0 0 1-.97-4.28c0-5.52 4.5-10 10.04-10 5.52 0 9.96 4.5 9.96 10.03 0 5.5-4.5 9.45-9.96 9.45Zm5.5-7.5c-.3-.15-1.78-.88-2.06-.98-.27-.1-.47-.15-.67.15-.2.3-.77.98-.95 1.18-.17.2-.35.22-.65.07-.3-.15-1.27-.47-2.42-1.5-.9-.8-1.5-1.8-1.67-2.1-.18-.3-.02-.46.13-.6.13-.14.3-.35.45-.53.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.5h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.2 5.08 4.48.7.3 1.26.48 1.7.62.72.23 1.37.2 1.88.12.57-.08 1.78-.73 2.03-1.43.25-.7.25-1.3.17-1.43-.07-.12-.27-.2-.57-.35Z"/></svg>
    <span class="wa-chat-label">Chat with us</span>
</a>