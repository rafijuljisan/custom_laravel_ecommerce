{{-- resources/views/mykhata/privacy.blade.php --}}
@extends('mykhata.layout')

@section('title', 'MyKhata Privacy Policy')
@section('description', 'Privacy Policy for the MyKhata app: what data MyKhata handles, how Google sign-in and Google Drive backup work, and how you can delete your data.')

@section('content')
    <h1>MyKhata Privacy Policy</h1>
    <p class="meta">Last updated: September 19, 2026</p>

    <p>
        This Privacy Policy explains how the <strong>MyKhata</strong> app
        (&ldquo;MyKhata&rdquo;, &ldquo;the app&rdquo;) handles your information.
        The app is available on the home page at
        <a href="{{ route('mykhata.home') }}">{{ route('mykhata.home') }}</a>.
    </p>

    <h2>1. Information stored in the app</h2>
    <p>
        The records you enter in MyKhata (transactions, wallets, categories, party ledgers,
        budgets, saving goals, shopping items, bike logs, blood donation records and your
        shop profile) are stored on your device. MyKhata does not upload this data to our
        servers.
    </p>

    <h2>2. Google sign-in</h2>
    <p>
        If you choose to use Google Drive backup, you sign in with your Google account.
        MyKhata receives your Google account <strong>email address and display name</strong>.
        We use them only to show you which account is connected. We do not store them on
        our servers.
    </p>

    <h2>3. Google Drive backup</h2>
    <p>
        When you tap &ldquo;Backup to Google Drive&rdquo;, MyKhata uploads a backup file of
        your records to Google Drive using this permission:
    </p>
    <ul>
        <li>
            <code>https://www.googleapis.com/auth/drive.appdata</code> &ndash; lets MyKhata
            create and read files in its own hidden application data folder in your Drive.
        </li>
    </ul>
    <p>
        MyKhata cannot see, read, change or delete any other file in your Google Drive.
        The backup file goes directly from your device to your own Google Drive.
        We never receive a copy of it.
    </p>

    <h2>4. Google API Services User Data Policy</h2>
    <p>
        MyKhata&rsquo;s use and transfer to any other app of information received from Google APIs
        will adhere to the
        <a href="https://developers.google.com/terms/api-services-user-data-policy" target="_blank" rel="noopener">Google API Services User Data Policy</a>,
        including the Limited Use requirements. Google user data is used only to provide the
        backup feature you request. It is not used for advertising, is not sold, and is not
        shared with third parties.
    </p>

    <h2>5. Files on your device</h2>
    <p>
        MyKhata can save automatic backup files to your phone&rsquo;s storage (for example the
        Download folder) and can share a backup file through apps you select, such as WhatsApp or
        email. These actions happen only on your device and under your control.
    </p>

    <h2>6. Data sharing</h2>
    <p>
        We do not sell, rent or share your personal data. Your data is shared only when you
        choose to send a backup file to Google Drive or to another app.
    </p>

    <h2>7. Security</h2>
    <p>
        Your records stay on your device, and you can protect access to the app with a PIN
        lock. Google Drive backups are protected by your Google account security.
    </p>

    <h2>8. Your choices and data deletion</h2>
    <ul>
        <li><strong>Disconnect Google:</strong> open your Google Account &rarr; Security &rarr;
            Third-party apps with account access &rarr; MyKhata &rarr; Remove access.</li>
        <li><strong>Delete Drive backups:</strong> open Google Drive &rarr; Settings &rarr;
            Manage apps &rarr; MyKhata &rarr; Options &rarr; Delete hidden app data.</li>
        <li><strong>Delete data on your device:</strong> use &ldquo;Erase All Data&rdquo; in the app
            settings, or uninstall the app.</li>
    </ul>

    <h2>9. Children</h2>
    <p>MyKhata is not directed at children under 13, and we do not knowingly collect their information.</p>

    <h2>10. Changes to this policy</h2>
    <p>
        We may update this policy from time to time. The date at the top shows when it was
        last changed.
    </p>

    <h2>11. Contact</h2>
    <p>
        Email: <a href="mailto:rafijuljisan@gmail.com">rafijuljisan@gmail.com</a><br>
        Phone: +880 1957-850240
    </p>
@endsection
