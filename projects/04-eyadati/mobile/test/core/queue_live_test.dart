import 'dart:async';
import 'dart:convert';

import 'package:eyadati/core/realtime/queue_live.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:stream_channel/stream_channel.dart';
import 'package:web_socket_channel/web_socket_channel.dart';

/// In-memory WebSocket: what the client sends lands in [sent]; [server] pushes frames to the client.
class FakeSocket extends StreamChannelMixin<dynamic> implements WebSocketChannel {
  final server = StreamController<dynamic>();
  final sent = <Map<String, dynamic>>[];
  late final _sink = _Sink(this);

  @override
  Stream<dynamic> get stream => server.stream;

  @override
  WebSocketSink get sink => _sink;

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

class _Sink implements WebSocketSink {
  _Sink(this.s);

  final FakeSocket s;

  @override
  void add(dynamic data) => s.sent.add(jsonDecode(data as String) as Map<String, dynamic>);

  @override
  Future<void> close([int? closeCode, String? closeReason]) async => s.server.close();

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

const cfg = RealtimeConfig(enabled: true, key: 'k', host: 'localhost', port: 8080);

void main() {
  test('builds the Reverb (Pusher protocol) URL', () {
    expect(cfg.uri.toString(), 'ws://localhost:8080/app/k?protocol=7&client=dart&version=1.0&flash=false');
    expect(RealtimeConfig.disabled.uri, isNull);
    expect(RealtimeConfig.fromJson({'enabled': true, 'key': 'x', 'host': 'h', 'port': 443, 'scheme': 'https'}).uri!.scheme, 'wss');
  });

  test('subscribes, answers pings and reports queue changes', () async {
    final socket = FakeSocket();
    var changes = 0;
    final live = QueueLive(
      config: cfg,
      channel: 'queue.1.2026-12-19',
      onChange: () => changes++,
      socketFactory: (_) => socket,
      pollInterval: const Duration(hours: 1),
    )..start();
    final modes = <bool>[];
    live.live.listen(modes.add);

    socket.server.add(jsonEncode({'event': 'pusher:connection_established', 'data': '{}'}));
    await pumpEventQueue();
    expect(socket.sent.single['event'], 'pusher:subscribe');
    expect((socket.sent.single['data'] as Map)['channel'], 'queue.1.2026-12-19');

    socket.server.add(jsonEncode({'event': 'pusher_internal:subscription_succeeded', 'channel': 'queue.1.2026-12-19'}));
    socket.server.add(jsonEncode({'event': 'pusher:ping'}));
    socket.server.add(jsonEncode({'event': 'queue.changed', 'data': '{}'}));
    socket.server.add('not json');
    await pumpEventQueue();
    expect(live.isLive, isTrue);
    expect(modes, [true]);
    expect(socket.sent.last['event'], 'pusher:pong');
    expect(changes, 2); // once on subscribe (catch-up) + once for the event

    await socket.server.close();
    await pumpEventQueue();
    expect(live.isLive, isFalse);
    live.dispose();
  });

  test('falls back to polling every interval when there is no socket', () async {
    var changes = 0;
    final live = QueueLive(
      config: RealtimeConfig.disabled,
      channel: 'c',
      onChange: () => changes++,
      pollInterval: const Duration(milliseconds: 20),
    )..start();
    await Future<void>.delayed(const Duration(milliseconds: 75));
    live.dispose();
    expect(changes, greaterThanOrEqualTo(3));
  });
}
