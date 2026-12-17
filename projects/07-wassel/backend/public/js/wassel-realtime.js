/*
 * Wassel dashboard realtime: a minimal Pusher-protocol client for Laravel Reverb on the private "dispatch"
 * channel (authorised through /broadcasting/auth with the dashboard session). On each event it dispatches a
 * browser event "wassel:dispatch" that Livewire pages listen to. Pages also poll, so nothing breaks without it.
 */
(function () {
    var RT = window.WASSEL_RT;
    if (!RT || !RT.key || !('WebSocket' in window)) return;
    var socket = null, retryTimer = null;

    function connect() {
        var url = (RT.scheme === 'https' ? 'wss' : 'ws') + '://' + RT.host + ':' + RT.port + '/app/' + RT.key + '?protocol=7&client=js&version=8.4.0&flash=false';
        try { socket = new WebSocket(url); } catch (e) { return retry(); }
        socket.onmessage = function (m) {
            var msg; try { msg = JSON.parse(m.data); } catch (e) { return; }
            if (msg.event === 'pusher:connection_established') {
                var socketId = JSON.parse(msg.data).socket_id;
                var body = new URLSearchParams({ socket_id: socketId, channel_name: 'private-dispatch' });
                fetch(RT.authUrl, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': RT.csrf, Accept: 'application/json' } })
                    .then(function (r) { if (!r.ok) throw r; return r.json(); })
                    .then(function (a) { socket.send(JSON.stringify({ event: 'pusher:subscribe', data: { channel: 'private-dispatch', auth: a.auth } })); })
                    .catch(function () {});
            } else if (msg.event === 'pusher_internal:subscription_succeeded') {
                window.dispatchEvent(new CustomEvent('wassel:live', { detail: true }));
            } else if (msg.event === 'pusher:ping') {
                socket.send(JSON.stringify({ event: 'pusher:pong', data: {} }));
            } else if (msg.event === 'order.changed' || msg.event === 'driver.moved') {
                var data = typeof msg.data === 'string' ? JSON.parse(msg.data) : msg.data;
                window.dispatchEvent(new CustomEvent('wassel:dispatch', { detail: { event: msg.event, data: data } }));
            }
        };
        socket.onclose = socket.onerror = function () { socket = null; window.dispatchEvent(new CustomEvent('wassel:live', { detail: false })); retry(); };
    }
    function retry() { if (!retryTimer) retryTimer = setTimeout(function () { retryTimer = null; connect(); }, 15000); }
    connect();
})();
