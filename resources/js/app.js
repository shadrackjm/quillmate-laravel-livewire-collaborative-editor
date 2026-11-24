import './echo';
import './editor';

// Livewire's requests carry this browser's Reverb connection id, so broadcast()->toOthers() can skip the sender
document.addEventListener('livewire:init', () => {
    window.Livewire.interceptRequest(({ request }) => {
        if (window.Echo.socketId()) request.options.headers['X-Socket-ID'] = window.Echo.socketId();
    });
});
