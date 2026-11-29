<x-admin.layout title="Новый пароль">
    <form method="post" action="{{ route('admin.password.update') }}" class="card narrow">
        @csrf
        <h1>Новый пароль</h1>
        <input type="hidden" name="token" value="{{ $token }}">
        <label>E-mail
            <input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username">
        </label>
        <label>Новый пароль
            <input type="password" name="password" required minlength="10" autocomplete="new-password">
        </label>
        <label>Повторите пароль
            <input type="password" name="password_confirmation" required minlength="10" autocomplete="new-password">
        </label>
        <p class="muted">Не короче 10 символов.</p>
        @error('email')
            <p class="error">{{ $message }}</p>
        @enderror
        @error('password')
            <p class="error">{{ $message }}</p>
        @enderror
        <button type="submit">Сохранить пароль</button>
    </form>
</x-admin.layout>
