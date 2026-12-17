import 'dart:async';
import 'dart:convert';

import 'package:web_socket_channel/web_socket_channel.dart';

import '../config.dart';

/// Where to reach Laravel Reverb (GET /realtime).
class RealtimeConfig {
  const RealtimeConfig({required this.enabled, this.key, this.host, this.port, this.scheme = 'http'});

  factory RealtimeConfig.fromJson(Map<String, dynamic> j) => RealtimeConfig(
    enabled: j['enabled'] == true,
    key: j['key'] as String?,
    host: j['host'] as String?,
    port: (j['port'] as num?)?.toInt(),
    scheme: (j['scheme'] as String?) ?? 'http',
  );

  static const disabled = RealtimeConfig(enabled: false);

  final bool enabled;
  final String? key;
  final String? host;
  final int? port;
  final String scheme;

  Uri? get uri => enabled && key != null && host != null
      ? Uri.parse('${scheme == 'https' ? 'wss' : 'ws'}://$host:${port ?? 8080}/app/$key?protocol=7&client=dart&version=1.0&flash=false')
      : null;
}

typedef SocketFactory = WebSocketChannel Function(Uri uri);

/// Live queue updates: subscribes to a public Reverb channel (Pusher protocol) and calls [onChange] on every
/// `queue.changed` event. While the socket is down it calls [onChange] every 15 s instead (polling fallback),
/// and keeps a slow 60 s safety poll while it is up. [live] tells the UI which mode is active.
class QueueLive {
  QueueLive({
    required this.config,
    required this.channel,
    required this.onChange,
    SocketFactory? socketFactory,
    this.pollInterval = AppConfig.pollInterval,
  }) : _connect = socketFactory ?? WebSocketChannel.connect;

  final RealtimeConfig config;
  final String channel;
  final void Function() onChange;
  final Duration pollInterval;
  final SocketFactory _connect;

  WebSocketChannel? _ws;
  StreamSubscription<dynamic>? _sub;
  Timer? _poll;
  Timer? _reconnect;
  int _ticks = 0;
  bool _disposed = false;
  bool _live = false;

  final _liveCtrl = StreamController<bool>.broadcast();

  Stream<bool> get live => _liveCtrl.stream;
  bool get isLive => _live;

  void start() {
    _poll = Timer.periodic(pollInterval, (_) {
      _ticks++;
      if (!_live || _ticks % 4 == 0) onChange();
    });
    _open();
  }

  void _open() {
    final uri = config.uri;
    if (_disposed || uri == null) return;
    try {
      _ws = _connect(uri);
      _sub = _ws!.stream.listen(_onMessage, onError: (_) => _down(), onDone: _down, cancelOnError: true);
    } catch (_) {
      _down();
    }
  }

  void _onMessage(dynamic raw) {
    final Map<String, dynamic> msg;
    try {
      msg = jsonDecode(raw as String) as Map<String, dynamic>;
    } catch (_) {
      return;
    }
    switch (msg['event']) {
      case 'pusher:connection_established':
        _send({
          'event': 'pusher:subscribe',
          'data': {'channel': channel},
        });
      case 'pusher_internal:subscription_succeeded':
        _setLive(true);
        onChange();
      case 'pusher:ping':
        _send({'event': 'pusher:pong', 'data': <String, dynamic>{}});
      case 'queue.changed':
        onChange();
    }
  }

  void _send(Map<String, dynamic> m) {
    try {
      _ws?.sink.add(jsonEncode(m));
    } catch (_) {}
  }

  void _down() {
    _setLive(false);
    _sub?.cancel();
    _sub = null;
    _ws = null;
    if (_disposed) return;
    _reconnect?.cancel();
    _reconnect = Timer(const Duration(seconds: 10), _open);
  }

  void _setLive(bool v) {
    if (_live == v) return;
    _live = v;
    if (!_liveCtrl.isClosed) _liveCtrl.add(v);
  }

  void dispose() {
    _disposed = true;
    _poll?.cancel();
    _reconnect?.cancel();
    _sub?.cancel();
    _ws?.sink.close();
    _liveCtrl.close();
  }
}
