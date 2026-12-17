import 'package:flutter_riverpod/flutter_riverpod.dart';

/// Session counter shown on the home and scanner screens (resets on app restart or manually).
class SessionCounter extends Notifier<({int claims, int portions})> {
  @override
  ({int claims, int portions}) build() => (claims: 0, portions: 0);

  void add(int portions) => state = (claims: state.claims + 1, portions: state.portions + portions);

  void reset() => state = (claims: 0, portions: 0);
}

final sessionProvider = NotifierProvider<SessionCounter, ({int claims, int portions})>(SessionCounter.new);
