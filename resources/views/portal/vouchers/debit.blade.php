@php
  $isReadOnlyPortalUser = request()->attributes->get('clientPortalRole') === 'staff';
@endphp
<!DOCTYPE html>
<html lang="ur" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $voucherTitle }} — {{ $client->name }}</title>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Nastaliq+Urdu:wght@400;700&display=swap" rel="stylesheet">
  <style>
    *{box-sizing:border-box}
    :root{--rail:60px;--panel:#b8d9fb;--table:#212529}
    body{margin:0;background:#eee;color:#17233b;font-family:'Noto Nastaliq Urdu',serif;direction:rtl}
    #ls,#rs{position:fixed;top:0;bottom:0;width:var(--rail);background:linear-gradient(180deg,#0d47a1,#1565c0);display:flex;flex-direction:column;z-index:100}
    #ls{right:0;box-shadow:-2px 0 8px rgba(0,0,0,.3)}#rs{left:0;box-shadow:2px 0 8px rgba(0,0,0,.3)}
    .s-top{height:60px;display:flex;align-items:center;justify-content:center;background:#0a3880;border-bottom:1px solid rgba(255,255,255,.15);flex-shrink:0}
    .s-top img{width:36px;height:36px;object-fit:contain;border-radius:4px}
    .s-nav{flex:1;overflow-y:auto;overflow-x:hidden}.s-nav::-webkit-scrollbar{width:0}
    .si{display:flex;flex-direction:column;align-items:center;justify-content:center;width:var(--rail);min-height:68px;color:#fff;text-decoration:none;border:0;border-bottom:1px solid rgba(255,255,255,.08);transition:background .15s;padding:6px 4px;cursor:pointer;background:none;font:inherit}
    .si:hover,.si:focus,.si.active{background:rgba(255,255,255,.18);outline:none}
    .si svg{margin-bottom:3px;flex-shrink:0}
    .si span{font-size:11px;direction:rtl;line-height:1.3;text-align:center}
    .s-bot{border-top:1px solid rgba(255,255,255,.15)}
    main{margin:0 var(--rail);min-height:100vh}
    .title{height:38px;padding:1px 14px;background:#eee;text-align:right;font-size:23px}
    .workspace{background:var(--panel);padding:8px 10px 12px}
    .messages{margin:0 0 8px;padding:6px 12px;border-radius:4px;background:#e8f5e9;color:#216b2c}
    .errors{margin:0 0 8px;padding:6px 12px;border-radius:4px;background:#ffebee;color:#a21c2c}
    .voucher-form{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:7px;align-items:end}
    .field{display:flex;min-width:0;flex-direction:column;gap:2px}
    .field[hidden]{display:none}
    .field label{font-size:15px;font-weight:700;line-height:1.55}
    .field input,.field select{min-width:0;width:100%;height:34px;padding:4px 7px;border:1px solid #c1cbd4;border-radius:3px;background:#fff;font:700 16px Arial,'Noto Nastaliq Urdu',sans-serif}
    .field input[readonly]{background:#e8edf1}
    .field input:focus,.field select:focus{outline:2px solid #1565c0}
    .number{grid-column:span 1}.date{grid-column:span 2}.party{grid-column:span 2}.details{grid-column:span 2}.marfat{grid-column:span 2}.amount{grid-column:span 1}.balance{grid-column:span 2}
    .account-row{display:flex;gap:4px}.account-row input:first-child{width:38%}.account-row input:last-child{flex:1}
    .form-actions{grid-column:1/-1;display:flex;gap:8px;align-items:center;margin-top:1px}
    button,.button{border:1px solid #1565c0;border-radius:3px;background:#1565c0;color:#fff;padding:6px 14px;font:16px 'Noto Nastaliq Urdu',serif;cursor:pointer;text-decoration:none}
    .save{background:#dc3545;border-color:#dc3545}.delete{background:#b42332;border-color:#b42332}.secondary{background:#eaf3fb;color:#174a7e}
    .status{min-height:22px;color:#174a7e;font-size:13px}
    .balances{grid-column:1/-1;display:flex;gap:12px;flex-wrap:wrap;font:700 13px Arial,sans-serif}
    .balances span{padding:3px 8px;background:#d8eaff;border:1px solid #a9c8e8}
    .tables{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:10px}
    .table-title{text-align:center;font-size:22px;line-height:1.8}
    .table-wrap{overflow:auto;max-height:calc(100vh - 260px);min-height:128px}
    table{width:100%;border-collapse:collapse;white-space:nowrap;direction:rtl;font:13px Arial,'Noto Nastaliq Urdu',sans-serif}
    th{position:sticky;top:0;background:var(--table);color:#fff;padding:8px 7px;text-align:right}
    td{padding:7px;border:1px solid #d5e0eb;background:#bfddfb;color:#173b5b}
    tfoot td{font-weight:700;background:#a9d0f7}
    .row-actions{display:flex;gap:5px;align-items:center}
    .row-actions button,.row-actions a{padding:3px 8px;font-size:12px}
    .row-actions form{margin:0}
    .empty{text-align:center;color:#526b83}
    @media(max-width:900px){.voucher-form{grid-template-columns:repeat(6,minmax(0,1fr))}.number,.date,.party,.details,.marfat,.amount,.balance{grid-column:span 2}.tables{grid-template-columns:1fr}.table-wrap{max-height:42vh}}
    @media(max-width:560px){:root{--rail:42px}.si{min-height:54px;padding:5px 2px}.si span{font-size:9px}.title{font-size:20px}.workspace{padding:7px}.voucher-form{grid-template-columns:repeat(2,minmax(0,1fr))}.number,.date,.party,.details,.marfat,.amount,.balance{grid-column:span 1}.balance{grid-column:1/-1}.field label{font-size:13px}.form-actions{flex-wrap:wrap}}
  </style>
</head>
<body>
  <div id="rs">
    <div class="s-top"><svg width="26" height="26" fill="none" stroke="rgba(255,255,255,.6)" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/></svg></div>
    <div class="s-nav">
      <a href="{{ route('client.portal.vouchers.jv', $client->slug) }}" class="si"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg><span>JV</span></a>
      <a href="{{ route('client.portal.vouchers.debit', $client->slug) }}" class="si {{ $voucherType === 'debit' ? 'active' : '' }}"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6L9 12.75l4.286-4.286a11.948 11.948 0 014.306 6.43l.776 2.898m0 0l3.182-5.511m-3.182 5.51l-5.511-3.181"/></svg><span>بنام رقم</span></a>
      <a href="{{ route('client.portal.vouchers.credit', $client->slug) }}" class="si {{ $voucherType === 'credit' ? 'active' : '' }}"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941"/></svg><span>جمع رقم</span></a>
      <a href="{{ route('client.portal.vouchers.agrai', $client->slug) }}" class="si {{ $voucherType === 'agrai' ? 'active' : '' }}"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg><span>وصولی رقم</span></a>
      <a href="{{ route('client.portal.reports.agrai', $client->slug) }}" class="si"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/></svg><span>شیٹ</span></a>
      <a href="{{ route('client.portal.reports.cash', $client->slug) }}" class="si"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75"/></svg><span>کیش بک</span></a>
      <a href="{{ route('client.portal.reports.dailybook', $client->slug) }}" class="si"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg><span>روزنامچہ</span></a>
      <a href="{{ route('client.portal.reports.balance', $client->slug) }}" class="si"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v17.25m0 0c-1.472 0-2.882.265-4.185.75M12 20.25c1.472 0 2.882.265 4.185.75M18.75 4.97A48.416 48.416 0 0012 4.5c-2.291 0-4.545.16-6.75.47m13.5 0c1.01.143 2.01.317 3 .52m-3-.52l2.62 10.726c.122.499-.106 1.028-.589 1.202a5.988 5.988 0 01-2.031.352 5.988 5.988 0 01-2.031-.352c-.483-.174-.711-.703-.59-1.202L18.75 4.971zm-16.5.52c.99-.203 1.99-.377 3-.52m0 0l2.62 10.726c.122.499-.106 1.028-.589 1.202a5.989 5.988 0 01-2.031.352 5.989 5.988 0 01-2.031-.352c-.483-.174-.711-.703-.59-1.202L5.25 4.971z"/></svg><span>بیلنس</span></a>
      <a href="{{ route('client.portal.ledger.party', $client->slug) }}" class="si"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z"/></svg><span>کھاتہ پارٹی</span></a>
    </div>
  </div>
  <div id="ls">
    <div class="s-top"><img src="{{ asset('images/elemeentra-logo.jpeg') }}" alt="Logo"></div>
    <div class="s-nav">
      <a href="{{ route('client.portal.accounts.create', $client->slug) }}" class="si"><svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 0110.374 21c-2.331 0-4.512-.645-6.374-1.766z"/></svg><span>نیو کسٹمر</span></a>
      <a href="{{ route('client.portal.items.create', $client->slug) }}" class="si"><svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg><span>نیو جنس</span></a>
      <a href="{{ route('client.portal.bills.sale', $client->slug) }}" class="si"><svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75"/></svg><span>سیل مال</span></a>
      <a href="{{ route('client.portal.bills.index', $client->slug) }}" class="si"><svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.224.72-.101 1.5.247 2.158m0 0a3 3 0 004.985 1.218M7 10h10m-7 3h7"/></svg><span>بل پرنٹ</span></a>
      <a href="{{ route('client.portal.ledger.banam', $client->slug) }}" class="si"><svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5zm6-10.125a1.875 1.875 0 11-3.75 0 1.875 1.875 0 013.75 0zm1.294 6.336a6.721 6.721 0 01-3.17.789 6.721 6.721 0 01-3.17-.789 3.376 3.376 0 016.34 0z"/></svg><span>بنام گاہک</span></a>
      <a href="{{ route('client.portal.stock.ledger', $client->slug) }}" class="si"><svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5"/></svg><span>مال کھاتہ</span></a>
    </div>
    <div class="s-bot">
      <a href="{{ route('client.portal.settings', $client->slug) }}" class="si"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg><span style="font-family:sans-serif;font-size:9px">Settings</span></a>
      <form method="POST" action="/{{ $client->slug }}/logout">@csrf<button type="submit" class="si"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg><span style="font-family:sans-serif;font-size:9px">Logout</span></button></form>
    </div>
  </div>
  <main>
    <div class="title">{{ $voucherTitle }}</div>
    <section class="workspace">
      @if (session('success'))
        <div class="messages" role="status">{{ session('success') }}</div>
      @endif
      @if ($errors->any())
        <div class="errors" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
      @endif

      <form
        id="debit-voucher-form"
        class="voucher-form"
        method="POST"
        action="{{ route('client.portal.vouchers.'.$voucherType.'.store', ['slug' => $client->slug]) }}"
        data-ledger-url="{{ route('client.portal.vouchers.'.$voucherType.'.ledger', ['slug' => $client->slug]) }}"
        data-lookup-url="{{ route('client.portal.vouchers.'.$voucherType.'.lookup', ['slug' => $client->slug]) }}"
        data-next-invoice="{{ $nextInvoiceNumber }}"
        data-today="{{ $today }}"
        data-voucher-type="{{ $voucherType }}"
        data-voucher-title="{{ $voucherTitle }}"
      >
        @csrf
        <input type="hidden" name="voucher_id" id="voucher-id" value="{{ old('voucher_id') }}">
        <input type="hidden" name="party_account_id" id="party-account-id" value="{{ old('party_account_id') }}">
        <input type="hidden" name="marfat_account_id" id="marfat-account-id" value="{{ old('marfat_account_id') }}">

        <div class="field number">
          <label for="invoice-number">انوائس #</label>
          <input id="invoice-number" name="inv_no" value="{{ old('inv_no', $nextInvoiceNumber) }}" autocomplete="off" autofocus required @disabled($isReadOnlyPortalUser)>
        </div>
        <div class="field date">
          <label for="voucher-date">تاریخ #</label>
          <input id="voucher-date" name="voucher_date" type="date" value="{{ old('voucher_date', $today) }}" required @disabled($isReadOnlyPortalUser)>
        </div>
        <div class="field party">
          <label for="party-code">نام پارٹی</label>
          <div class="account-row">
            <input id="party-code" name="party_code" list="party-options" value="{{ old('party_code') }}" autocomplete="off" required @disabled($isReadOnlyPortalUser)>
            <input id="party-name" type="text" value="{{ old('party_name') }}" readonly aria-label="پارٹی کا نام">
          </div>
          <datalist id="party-options">
            @foreach ($accounts as $account)
              <option value="{{ $account->code }}" data-account-id="{{ $account->id }}" data-account-name="{{ $account->name_ur }}" data-marfat-account-id="{{ $account->marfat_account_id ?? '' }}" data-marfat-account-code="{{ $account->marfat_account_code ?? '' }}" data-marfat-account-name="{{ $account->marfat_account_name ?? '' }}">{{ $account->name_ur }}</option>
            @endforeach
          </datalist>
        </div>
        <div class="field details">
          <label for="narration">تفصیلات</label>
          <input id="narration" name="narration" value="{{ old('narration') }}" maxlength="255" @disabled($isReadOnlyPortalUser)>
        </div>
        <div class="field marfat" @if ($voucherType === 'agrai') hidden @endif>
          <label for="marfat-code">معرفت</label>
          <select id="marfat-code" name="marfat_code" data-old-marfat-code="{{ old('marfat_code') }}" @disabled($isReadOnlyPortalUser)>
            <option value="">پہلے پارٹی منتخب کریں</option>
          </select>
        </div>
        <div class="field amount">
          <label for="amount">{{ $voucherType === 'credit' ? 'جمع Rs' : ($voucherType === 'agrai' ? 'وصولی Rs' : 'بنام Rs') }}</label>
          <input id="amount" name="amount" type="number" min="0.01" step="0.01" value="{{ old('amount') }}" required @disabled($isReadOnlyPortalUser)>
        </div>
        <div class="field balance">
          <label for="previous-balance">{{ $voucherType === 'agrai' ? 'بقایا رقم' : 'سابقہ رقم' }}</label>
          <input id="previous-balance" type="text" value="0" readonly>
        </div>

        <div class="form-actions">
          @unless($isReadOnlyPortalUser)<button class="save" id="save-button" type="submit">Submit</button>@endunless
          <button class="delete" id="delete-button" type="button" hidden @disabled($isReadOnlyPortalUser)>واؤچر حذف کریں</button>
          <span class="status" id="form-status" role="status" aria-live="polite"></span>
        </div>
        <div class="balances" aria-live="polite">
          <span>کل ڈیبٹ: <b id="ledger-total-debit">0</b></span>
          <span>کل جمع: <b id="ledger-total-credit">0</b></span>
          <span>بیلنس: <b id="ledger-balance">0</b></span>
        </div>
      </form>

      <div class="tables">
        <section>
          <div class="table-title">{{ $todayTableTitle ?? $voucherTitle }}</div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>واؤچر #</th><th>تاریخ</th><th>قسم</th><th>کوڈ</th><th>نام</th><th>تفصیلات</th>@unless ($voucherType === 'agrai')<th>معرفت</th>@endunless<th>رقم</th><th>عمل</th></tr></thead>
              <tbody>
                @forelse ($todayVouchers as $entry)
                  <tr>
                    <td>{{ $entry->inv_no }}</td>
                    <td>{{ $entry->voucher_date }}</td>
                    <td>{{ $voucherTitle }}</td>
                    <td>{{ $entry->party_code }}</td>
                    <td>{{ $entry->party_name }}</td>
                    <td>{{ $entry->narration }}</td>
                    @unless ($voucherType === 'agrai')<td>{{ $entry->marfat_code }}</td>@endunless
                    <td>{{ number_format(abs((float) $entry->amount), 2) }}</td>
                    <td>
                      <div class="row-actions">
                        <button class="load-voucher secondary" type="button" data-invoice="{{ $entry->inv_no }}">کھولیں</button>
                        @unless($isReadOnlyPortalUser)
                        <form method="POST" action="{{ route('client.portal.vouchers.'.$voucherType.'.destroy', ['slug' => $client->slug, 'voucher' => $entry->id]) }}" onsubmit="return confirm('کیا آپ یہ واؤچر حذف کرنا چاہتے ہیں؟')">
                          @csrf
                          @method('DELETE')
                          <button class="delete" type="submit">حذف</button>
                        </form>
                        @endunless
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr><td class="empty" colspan="{{ $voucherType === 'agrai' ? 8 : 9 }}">آج کوئی {{ $todayTableTitle ?? $voucherTitle }} واؤچر موجود نہیں۔</td></tr>
                @endforelse
              </tbody>
              <tfoot><tr><td colspan="{{ $voucherType === 'agrai' ? 6 : 7 }}">کل</td><td>{{ number_format($todayTotal, 2) }}</td><td></td></tr></tfoot>
            </table>
          </div>
        </section>

        <section>
          <div class="table-title">{{ $voucherType === 'agrai' ? 'کسٹمر بقایا لیجر' : 'کھاتہ پارٹی لیجر' }}</div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>انوائس</th><th>تاریخ</th><th>قسم</th><th>تفصیلات</th><th>بنام</th><th>جمع</th><th>بیلنس</th></tr></thead>
              <tbody id="party-ledger-rows"><tr><td class="empty" colspan="7">پارٹی منتخب کریں۔</td></tr></tbody>
              <tfoot><tr><td colspan="4">کل</td><td id="party-ledger-total-debit">0</td><td id="party-ledger-total-credit">0</td><td id="party-ledger-balance">0</td></tr></tfoot>
            </table>
          </div>
        </section>
      </div>
    </section>
  </main>
  <script>
    (() => {
      const form = document.getElementById('debit-voucher-form');
      const invoiceInput = document.getElementById('invoice-number');
      const voucherIdInput = document.getElementById('voucher-id');
      const dateInput = document.getElementById('voucher-date');
      const partyCodeInput = document.getElementById('party-code');
      const partyIdInput = document.getElementById('party-account-id');
      const partyNameInput = document.getElementById('party-name');
      const marfatCodeInput = document.getElementById('marfat-code');
      const marfatIdInput = document.getElementById('marfat-account-id');
      const amountInput = document.getElementById('amount');
      const previousBalanceInput = document.getElementById('previous-balance');
      const ledgerRows = document.getElementById('party-ledger-rows');
      const status = document.getElementById('form-status');
      const deleteButton = document.getElementById('delete-button');
      const saveButton = document.getElementById('save-button');
      let currentBalance = 0;
      let currentAccountType = null;
      let currentBalanceNormalBalance = 'banam';
      let ledgerRequestVersion = 0;

      const formatAmount = (value) => Number(value || 0).toLocaleString('en-PK', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
      });
      const formatBalance = (value, normalBalance = 'banam') => {
        const signedBalance = Number(value || 0) * (normalBalance === 'jama' ? -1 : 1);
        if (signedBalance === 0) {
          return '0';
        }

        return `${formatAmount(Math.abs(signedBalance))} ${signedBalance < 0 ? 'جمع' : 'بنام'}`;
      };

      const showStatus = (message) => {
        status.textContent = message;
      };

      const addCell = (row, value) => {
        const cell = document.createElement('td');
        cell.textContent = value === null || value === undefined ? '' : String(value);
        row.appendChild(cell);
      };

      const clearLedger = () => {
        ledgerRequestVersion++;
        currentBalance = 0;
        currentAccountType = null;
        currentBalanceNormalBalance = 'banam';
        previousBalanceInput.value = '0';
        document.getElementById('ledger-total-debit').textContent = '0';
        document.getElementById('ledger-total-credit').textContent = '0';
        document.getElementById('ledger-balance').textContent = '0';
        document.getElementById('party-ledger-total-debit').textContent = '0';
        document.getElementById('party-ledger-total-credit').textContent = '0';
        document.getElementById('party-ledger-balance').textContent = '0';
        ledgerRows.replaceChildren();
        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = 7;
        cell.className = 'empty';
        cell.textContent = 'پارٹی منتخب کریں۔';
        row.appendChild(cell);
        ledgerRows.appendChild(row);
      };

      const renderLedger = (ledger) => {
        ledgerRows.replaceChildren();
        currentBalance = Number(ledger.balance) || 0;
        currentAccountType = ledger.account.account_type;
        currentBalanceNormalBalance = ledger.account.normal_balance;
        updateBalancePreview();
        document.getElementById('ledger-total-debit').textContent = formatAmount(ledger.total_debit);
        document.getElementById('ledger-total-credit').textContent = formatAmount(ledger.total_credit);
        document.getElementById('ledger-balance').textContent = formatBalance(ledger.balance, currentBalanceNormalBalance);
        document.getElementById('party-ledger-total-debit').textContent = formatAmount(ledger.total_debit);
        document.getElementById('party-ledger-total-credit').textContent = formatAmount(ledger.total_credit);
        document.getElementById('party-ledger-balance').textContent = formatBalance(ledger.balance, currentBalanceNormalBalance);

        if (ledger.entries.length === 0) {
          const row = document.createElement('tr');
          const cell = document.createElement('td');
          cell.colSpan = 7;
          cell.className = 'empty';
          cell.textContent = 'اس پارٹی کی سابقہ انٹری موجود نہیں۔';
          row.appendChild(cell);
          ledgerRows.appendChild(row);
        } else {
          ledger.entries.forEach((entry) => {
            const row = document.createElement('tr');
            addCell(row, entry.inv_no);
            addCell(row, entry.date);
            addCell(row, {
              debit: 'بنام رقم',
              credit: 'جمع رقم',
              agrai: 'وصولی',
              jv: 'JV',
            }[entry.voucher_type] || entry.voucher_type);
            addCell(row, entry.narration);
            addCell(row, formatAmount(entry.debit));
            addCell(row, formatAmount(entry.credit));
            addCell(row, formatBalance(entry.balance, currentBalanceNormalBalance));
            ledgerRows.appendChild(row);
          });
        }

      };

      const updateBalancePreview = () => {
        const amount = Number(amountInput.value) || 0;
        const isCashCollection = form.dataset.voucherType === 'agrai'
          && currentAccountType === 'Cash';
        const isCashDeposit = form.dataset.voucherType === 'credit'
          && currentAccountType === 'Cash';
        const increasesNaturalBalance = isCashCollection || isCashDeposit
          ? (isCashCollection
            ? currentBalanceNormalBalance === 'jama'
            : currentBalanceNormalBalance === 'banam')
          : ['credit', 'agrai'].includes(form.dataset.voucherType)
            ? currentBalanceNormalBalance === 'jama'
            : currentBalanceNormalBalance === 'banam';
        const balance = currentBalance + (increasesNaturalBalance ? amount : -amount);

        previousBalanceInput.value = formatBalance(balance, currentBalanceNormalBalance);
      };

      const selectedOption = (listId, value) => Array.from(document.getElementById(listId).options)
        .find((option) => option.value === value);

      const updateMarfatOptions = (partyOption) => {
        const emptyOption = document.createElement('option');
        emptyOption.value = '';
        emptyOption.textContent = partyOption ? 'معرفت منتخب کریں (اختیاری)' : 'پہلے پارٹی منتخب کریں';
        marfatCodeInput.replaceChildren(emptyOption);

        if (partyOption?.dataset.marfatAccountId && partyOption.dataset.marfatAccountCode) {
          const option = document.createElement('option');
          option.value = partyOption.dataset.marfatAccountCode;
          option.dataset.accountId = partyOption.dataset.marfatAccountId;
          option.textContent = `${partyOption.dataset.marfatAccountCode} - ${partyOption.dataset.marfatAccountName}`;
          marfatCodeInput.appendChild(option);
          return option;
        }

        return null;
      };

      const loadPartyLedger = async () => {
        const selectedPartyId = partyIdInput.value;
        const accountId = selectedPartyId;
        if (!selectedPartyId || !accountId) {
          clearLedger();
          return;
        }

        clearLedger();
        const requestVersion = ++ledgerRequestVersion;
        previousBalanceInput.value = '…';
        const loadingRow = ledgerRows.querySelector('.empty');
        if (loadingRow) {
          loadingRow.textContent = 'کھاتہ پارٹی لیجر لوڈ ہو رہا ہے۔';
        }

        const url = new URL(form.dataset.ledgerUrl, window.location.origin);
        url.searchParams.set('account_id', accountId);
        url.searchParams.set('voucher_type', form.dataset.voucherType);
        if (voucherIdInput.value) {
          url.searchParams.set('exclude_voucher_id', voucherIdInput.value);
        }

        try {
          const response = await fetch(url, { headers: { Accept: 'application/json' } });
          if (!response.ok) {
            throw new Error('کھاتہ پارٹی لیجر لوڈ نہیں ہوسکا۔');
          }
          const ledger = await response.json();
          if (requestVersion !== ledgerRequestVersion || partyIdInput.value !== selectedPartyId) {
            return;
          }
          renderLedger(ledger);
          showStatus('');
        } catch (error) {
          if (requestVersion !== ledgerRequestVersion) {
            return;
          }
          previousBalanceInput.value = '—';
          showStatus(error.message);
        }
      };

      const selectParty = () => {
        const option = selectedOption('party-options', partyCodeInput.value.trim());
        partyIdInput.value = option ? option.dataset.accountId : '';
        partyNameInput.value = option ? option.dataset.accountName : '';
        marfatCodeInput.value = '';
        marfatIdInput.value = '';
        updateMarfatOptions(option);
        loadPartyLedger();
      };

      const selectMarfat = () => {
        const option = marfatCodeInput.selectedOptions[0];
        marfatIdInput.value = option?.dataset.accountId || '';
      };

      const moveFocusToNextField = (field) => {
        const fields = [
          invoiceInput,
          dateInput,
          partyCodeInput,
          document.getElementById('narration'),
          ...(form.dataset.voucherType === 'agrai' ? [] : [marfatCodeInput]),
          amountInput,
        ];
        const nextField = fields[fields.indexOf(field) + 1];
        (nextField || saveButton).focus();
      };

      const resetForm = (invoiceNumber = form.dataset.nextInvoice) => {
        form.reset();
        voucherIdInput.value = '';
        partyIdInput.value = '';
        marfatIdInput.value = '';
        invoiceInput.value = invoiceNumber;
        dateInput.value = form.dataset.today;
        partyNameInput.value = '';
        deleteButton.hidden = true;
        saveButton.textContent = 'Submit';
        clearLedger();
        showStatus('');
      };

      const lookupVoucher = async () => {
        const invoiceNumber = invoiceInput.value.trim();
        if (!invoiceNumber) {
          return;
        }

        resetForm(invoiceNumber);
        const url = new URL(form.dataset.lookupUrl, window.location.origin);
        url.searchParams.set('inv_no', invoiceNumber);

        try {
          const response = await fetch(url, { headers: { Accept: 'application/json' } });
          if (response.status === 404) {
            invoiceInput.value = form.dataset.nextInvoice;
            return;
          }
          if (!response.ok) {
            throw new Error('واؤچر تلاش نہیں ہوسکا۔');
          }

          const data = await response.json();
          if (data.reusable) {
            showStatus('یہ حذف شدہ واؤچر نمبر دوبارہ استعمال کیا جا سکتا ہے۔');
            return;
          }

          const voucher = data.voucher;
          voucherIdInput.value = voucher.id;
          invoiceInput.value = voucher.inv_no;
          dateInput.value = voucher.voucher_date;
          document.getElementById('narration').value = voucher.narration || '';
          amountInput.value = Math.abs(Number(voucher.amount));
          partyCodeInput.value = data.party ? data.party.code : '';
          const partyOption = selectedOption('party-options', partyCodeInput.value.trim());
          partyIdInput.value = data.party ? data.party.id : '';
          partyNameInput.value = data.party ? data.party.name_ur : '';
          const relatedMarfat = updateMarfatOptions(partyOption);
          if (data.marfat && relatedMarfat?.dataset.accountId === String(data.marfat.id)) {
            marfatCodeInput.value = data.marfat.code;
            marfatIdInput.value = data.marfat.id;
          }
          deleteButton.hidden = false;
          saveButton.textContent = 'اپ ڈیٹ کریں';
          await loadPartyLedger();
        } catch (error) {
          showStatus(error.message);
        }
      };

      partyCodeInput.addEventListener('input', () => {
        if (selectedOption('party-options', partyCodeInput.value.trim())) {
          selectParty();
        } else {
          partyIdInput.value = '';
          partyNameInput.value = '';
          marfatCodeInput.value = '';
          marfatIdInput.value = '';
          updateMarfatOptions(null);
          clearLedger();
        }
      });
      partyCodeInput.addEventListener('change', () => {
        if (!partyIdInput.value) {
          selectParty();
        }
      });
      marfatCodeInput.addEventListener('change', selectMarfat);
      amountInput.addEventListener('input', updateBalancePreview);
      document.getElementById('delete-button').addEventListener('click', () => {
        if (!voucherIdInput.value || !confirm('کیا آپ یہ واؤچر حذف کرنا چاہتے ہیں؟')) {
          return;
        }

        const deleteForm = document.createElement('form');
        deleteForm.method = 'POST';
        deleteForm.action = `${form.action}/${encodeURIComponent(voucherIdInput.value)}`;
        deleteForm.innerHTML = '<input name="_token" type="hidden"><input name="_method" type="hidden" value="DELETE">';
        deleteForm.querySelector('[name="_token"]').value = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
        document.body.appendChild(deleteForm);
        deleteForm.submit();
      });
      document.querySelectorAll('.load-voucher').forEach((button) => {
        button.addEventListener('click', () => {
          invoiceInput.value = button.dataset.invoice;
          lookupVoucher();
        });
      });

      form.addEventListener('keydown', async (event) => {
        if (event.key !== 'Enter' || !(event.target instanceof HTMLInputElement || event.target instanceof HTMLSelectElement)) {
          return;
        }

        event.preventDefault();
        if (event.target === invoiceInput) {
          await lookupVoucher();
          moveFocusToNextField(invoiceInput);
          return;
        }
        if (event.target === partyCodeInput) {
          selectParty();
        }
        if (event.target === marfatCodeInput) {
          selectMarfat();
        }

        moveFocusToNextField(event.target);
      });

      if (partyCodeInput.value) {
        const previousMarfatCode = marfatCodeInput.value.trim();
        const previousMarfatId = marfatIdInput.value;
        const option = selectedOption('party-options', partyCodeInput.value.trim());
        partyIdInput.value = option ? option.dataset.accountId : '';
        partyNameInput.value = option ? option.dataset.accountName : '';
        const relatedMarfat = updateMarfatOptions(option);
        const selectedMarfatCode = previousMarfatCode || marfatCodeInput.dataset.oldMarfatCode;
        if (relatedMarfat && relatedMarfat.value === selectedMarfatCode
          && (!previousMarfatId || relatedMarfat.dataset.accountId === previousMarfatId)) {
          marfatCodeInput.value = selectedMarfatCode;
          marfatIdInput.value = relatedMarfat.dataset.accountId;
        } else {
          marfatCodeInput.value = '';
          marfatIdInput.value = '';
        }
        loadPartyLedger();
      } else {
        updateMarfatOptions(null);
        clearLedger();
      }
    })();
  </script>
</body>
</html>
