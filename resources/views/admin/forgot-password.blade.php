<x-admin.layout title="Восстановление пароля">
    <form method="post" action="{{ route('admin.password.email') }}" class="card narrow">
        @csrf
        <h1>Восстановление пароля</h1>
        <p class="muted">Укажите e-mail, с которым входите в админку. Мы пришлём ссылку для смены пароля.</p>
        <label>E-mail
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </label>
        @error('email')
            <p class="error">{{ $message }}</p>
        @enderror
        <button type="submit">Отправить ссылку</button>
        <a href="{{ route('admin.login') }}" class="muted">Ко входу</a>
    </form>
</x-admin.layout>
