{{-- resources/views/mykhata/terms.blade.php --}}
@extends('mykhata.layout')

@section('title', 'MyKhata Terms of Service')
@section('description', 'Terms of Service for the MyKhata app: acceptable use, your data and backups, Google Drive integration, disclaimers and contact details.')

@section('content')
    <h1>MyKhata Terms of Service</h1>
    <p class="meta">Last updated: September 19, 2026</p>

    <p>
        These Terms of Service (&ldquo;Terms&rdquo;) govern your use of the <strong>MyKhata</strong>
        app (&ldquo;MyKhata&rdquo;, &ldquo;the app&rdquo;). By installing or using MyKhata you agree
        to these Terms. If you do not agree, please do not use the app.
    </p>

    <h2>1. About the app</h2>
    <p>
        MyKhata is a personal wallet and daily life management app. It lets you record income and
        expenses, keep party ledgers, set budgets and saving goals, and store other everyday
        records. Learn more on the <a href="{{ route('mykhata.home') }}">MyKhata home page</a>.
    </p>

    <h2>2. Your data</h2>
    <p>
        The records you enter are stored on your device. You own your data and are responsible
        for its accuracy. How we handle information is described in our
        <a href="{{ route('mykhata.privacy') }}">Privacy Policy</a>, which is part of these Terms.
    </p>

    <h2>3. Backups and data loss</h2>
    <ul>
        <li>You can create backups to your phone, share a backup file, or upload one to Google Drive.</li>
        <li>You are responsible for keeping your backups safe and up to date.</li>
        <li>Restoring a backup or using &ldquo;Erase All Data&rdquo; replaces or deletes the data currently in the app.
            These actions cannot be undone.</li>
        <li>Data can also be lost if you uninstall the app, lose your device, or clear the app storage
            without a backup.</li>
    </ul>

    <h2>4. Google account and Google Drive</h2>
    <p>
        Google Drive backup is optional. If you use it, you sign in with your own Google account and
        agree to Google&rsquo;s own terms and policies. MyKhata only accesses its own hidden application
        data folder in your Drive. You can disconnect MyKhata at any time from your Google Account settings.
    </p>

    <h2>5. Acceptable use</h2>
    <p>You agree not to:</p>
    <ul>
        <li>use the app for any unlawful purpose;</li>
        <li>copy, modify, reverse engineer or redistribute the app, except where the law allows it;</li>
        <li>try to interfere with the app&rsquo;s normal operation or bypass its security features.</li>
    </ul>

    <h2>6. Not financial advice</h2>
    <p>
        MyKhata is a record-keeping tool. Balances, reports and analytics are calculated from the
        data you enter. They are not accounting, tax, legal or financial advice. Please verify
        important figures yourself.
    </p>

    <h2>7. App lock</h2>
    <p>
        If you set a PIN, keeping it secret is your responsibility. If you forget it, we may not be
        able to recover your data.
    </p>

    <h2>8. Disclaimer of warranty</h2>
    <p>
        MyKhata is provided &ldquo;as is&rdquo; and &ldquo;as available&rdquo;, without warranties of any kind. We do
        not guarantee that the app will be error-free, uninterrupted, or that data will never be lost.
    </p>

    <h2>9. Limitation of liability</h2>
    <p>
        To the fullest extent permitted by law, we are not liable for any indirect, incidental or
        consequential damages, or for any loss of data, profits or business arising from your use of
        (or inability to use) the app.
    </p>

    <h2>10. Updates and changes</h2>
    <p>
        We may update the app and change these Terms from time to time. The date at the top shows the
        latest version. Continuing to use the app after a change means you accept the updated Terms.
    </p>

    <h2>11. Termination</h2>
    <p>
        You may stop using MyKhata at any time by uninstalling it. We may suspend or end access to
        features that depend on third-party services, such as Google Drive backup, if needed.
    </p>

    <h2>12. Governing law</h2>
    <p>These Terms are governed by the laws of Bangladesh.</p>

    <h2>13. Contact</h2>
    <p>
        Email: <a href="mailto:rafijuljisan@gmail.com">rafijuljisan@gmail.com</a><br>
        Phone: +880 1957-850240
    </p>
@endsection
