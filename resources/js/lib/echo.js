import axios from 'axios'
import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

let echo = null

/**
 * Koneksi Reverb dibuat sekali, saat pertama dibutuhkan.
 * Bila Reverb belum dikonfigurasi, mengembalikan null dan halaman tetap
 * berjalan dengan polling biasa.
 */
export function dapatkanEcho() {
    if (echo) return echo

    const key = import.meta.env.VITE_REVERB_APP_KEY
    if (!key) return null

    window.Pusher = Pusher
    const skema = import.meta.env.VITE_REVERB_SCHEME ?? 'https'

    echo = new Echo({
        broadcaster: 'reverb',
        key,
        wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
        wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 80),
        wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),
        forceTLS: skema === 'https',
        enabledTransports: ['ws', 'wss'],
        // Izin kanal diminta lewat axios: token CSRF diambil dari cookie XSRF-TOKEN
        // yang selalu terbaru, termasuk setelah sesi diperbarui saat masuk.
        authorizer: (channel) => ({
            authorize: (socketId, callback) => {
                axios
                    .post('/broadcasting/auth', { socket_id: socketId, channel_name: channel.name })
                    .then((r) => callback(null, r.data))
                    .catch((e) => callback(e, null))
            },
        }),
    })

    return echo
}