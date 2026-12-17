import 'package:flutter_test/flutter_test.dart';
import 'package:kafala/core/providers.dart';
import 'package:kafala/core/router/app_router.dart';
import 'package:kafala/features/auth/data/app_user.dart';
import 'package:kafala/features/auth/data/auth_repository.dart';

AppUser user(List<String> roles) => AppUser(id: 1, name: 'س', phone: '0590000003', roles: roles);

void main() {
  test('phone validation mirrors the backend (local 05XXXXXXXX or E.164)', () {
    expect(isValidPhone('0599123456'), isTrue);
    expect(isValidPhone('+966555012345'), isTrue);
    expect(isValidPhone('599123456'), isFalse);
    expect(isValidPhone('00966555012345'), isFalse);
  });

  test('Arabic-Indic digits typed on an Arabic keyboard are normalised', () {
    expect(normalizeDigits('٠٥٩٩١٢٣٤٥٦'), '0599123456');
    expect(normalizeDigits(' +966 555 012 345 '), '+966555012345');
  });

  test('role from the API roles list', () {
    expect(user(['agent']).role, UserRole.agent);
    expect(user(['sponsor']).role, UserRole.sponsor);
    expect(user(['officer']).role, UserRole.staff);
  });

  test('router redirects by auth state and role', () {
    expect(redirectFor(const AuthUnknown(), '/agent'), '/splash');
    expect(redirectFor(const SignedOut(), '/agent'), '/login');
    expect(redirectFor(SignedIn(user(['agent'])), '/login'), '/agent');
    expect(redirectFor(SignedIn(user(['agent'])), '/sponsor'), '/agent');
    expect(redirectFor(SignedIn(user(['agent'])), '/agent/uploads'), isNull);
    expect(redirectFor(SignedIn(user(['sponsor'])), '/agent'), '/sponsor');
    expect(redirectFor(SignedIn(user(['admin'])), '/agent'), '/unsupported');
  });
}
