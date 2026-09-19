{{-- resources/views/mykhata/home.blade.php --}}
@extends('mykhata.layout')

@section('title', 'MyKhata – Personal Wallet & Daily Life Management App')
@section('description', 'MyKhata is a personal wallet and daily life management app for tracking income, expenses, party ledgers, budgets and savings, with optional Google Drive backup.')

@section('content')
    <h1>MyKhata</h1>
    <p class="lede">
        MyKhata is a personal wallet and daily life management app for Android.
        Track your money, manage your customer and supplier ledgers, and keep your
        everyday records in one place.
    </p>

    <h2>What MyKhata does</h2>
    <ul>
        <li><strong>Income and expense tracking</strong> across multiple wallets and categories.</li>
        <li><strong>Party ledger (khata)</strong> to record money you owe and money owed to you.</li>
        <li><strong>Budgets, recurring bills and saving goals</strong> to plan ahead.</li>
        <li><strong>Reports and analytics</strong> with PDF export.</li>
        <li><strong>Daily life tools</strong> such as a shopping list, bike service log and blood donation record.</li>
        <li><strong>App lock (PIN)</strong> to keep your data private on your device.</li>
    </ul>

    <h2>Backup with Google Drive</h2>
    <div class="card">
        <p>
            MyKhata keeps your data on your own device. If you choose, you can sign in with
            your Google account to back up your data to Google Drive.
        </p>
        <ul>
            <li>MyKhata reads your Google account email and name only to show which account is connected.</li>
            <li>Backup files are stored in the hidden application data folder of your Google Drive.
                MyKhata cannot see or change any other file in your Drive.</li>
            <li>You can disconnect at any time from your Google Account settings.</li>
        </ul>
        <p style="margin-bottom:0;">
            Read the full details in our
            <a href="{{ route('mykhata.privacy') }}">MyKhata Privacy Policy</a>.
        </p>
    </div>

    <h2>Contact</h2>
    <p>
        Questions or feedback about MyKhata:<br>
        Email: <a href="mailto:rafijuljisan@gmail.com">rafijuljisan@gmail.com</a><br>
        Phone: +880 1957-850240
    </p>
@endsection
