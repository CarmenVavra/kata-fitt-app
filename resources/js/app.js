import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import themeSwitch from './components/theme';
import workoutPlayer from './components/player';
import exerciseLibrary from './components/library';
import profileSettings from './components/profile';
import registerForm from './components/register';
import adminPanel from './components/admin';

Alpine.plugin(focus);

Alpine.data('themeSwitch', themeSwitch);
Alpine.data('workoutPlayer', workoutPlayer);
Alpine.data('exerciseLibrary', exerciseLibrary);
Alpine.data('profileSettings', profileSettings);
Alpine.data('registerForm', registerForm);
Alpine.data('adminPanel', adminPanel);

window.Alpine = Alpine;
Alpine.start();

// PWA: Service Worker registrieren (nur über HTTPS bzw. localhost verfügbar)
if ('serviceWorker' in navigator && import.meta.env.PROD) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
