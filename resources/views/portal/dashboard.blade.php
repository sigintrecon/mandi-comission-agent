<!doctype html>
<html lang="ur" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#064b29">
  <title>{{ $client->name }} — ڈیش بورڈ</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Nastaliq+Urdu:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    *{box-sizing:border-box}
    :root{
      color-scheme:dark;
      --green-950:#061b10;
      --green-900:#092417;
      --green-850:#0b2b1a;
      --green-800:#064b29;
      --green-700:#08713a;
      --green-600:#168b41;
      --lime:#83d53b;
      --lime-soft:#b5ed78;
      --text:#f5fff3;
      --muted:#bad3bd;
    }
    html,body{min-width:320px;min-height:100%;margin:0}
    body{
      color:var(--text);
      background:linear-gradient(180deg,#0b2517 0%,#07190f 100%);
      font-family:'Noto Nastaliq Urdu','Jameel Noori Nastaleeq',serif;
      overflow-x:hidden;
    }
    button,a{font:inherit}
    a{color:inherit}
    button{cursor:pointer}
    .app-shell{min-height:100vh;display:flex;flex-direction:column;padding-bottom:76px}
    .topbar{
      min-height:62px;
      display:flex;
      align-items:center;
      gap:22px;
      padding:7px 2.4%;
      direction:ltr;
      color:#fff;
      background:linear-gradient(100deg,#003d21,#07562d 58%,#003d21);
      border-bottom:2px solid rgba(176,231,123,.22);
      box-shadow:0 3px 14px rgba(0,0,0,.2);
      position:relative;
      z-index:5;
    }
    .brand-lockup{order:4;display:flex;align-items:center;gap:10px;white-space:nowrap}
    .brand-mark{
      width:38px;
      height:38px;
      flex:0 0 38px;
      display:grid;
      place-items:center;
      overflow:hidden;
      border:1px solid rgba(255,255,255,.16);
      border-radius:50%;
      background:#000;
    }
    .brand-mark{display:block;flex:0 0 38px}
    .brand-mark img{width:100%;height:100%;object-fit:cover}
    .contact-copy{display:flex;flex-direction:column;align-items:flex-start;gap:2px;direction:rtl}
    .contact-prompt{color:#f3fff0;font-size:12px;line-height:1.8}
    .contact-link{display:flex;align-items:center;gap:5px;color:#c9f49e;font:600 11px/1.3 Inter,sans-serif;text-decoration:none;direction:ltr}
    .contact-link:hover,.contact-link:focus-visible{color:#fff;text-decoration:underline}
    .dashboard-date-time{order:2;display:flex;align-items:center;gap:12px;padding:9px 16px;border:1px solid rgba(198,240,151,.65);border-radius:12px;background:linear-gradient(145deg,#f3ffdf,#d9f5b5);color:#153b22;box-shadow:0 3px 12px rgba(0,0,0,.2);direction:ltr;font-family:Inter,sans-serif}
    .dashboard-date-time-icon{width:23px;height:23px;flex:0 0 23px;color:#28723a}
    .dashboard-date-time-icon svg{width:100%;height:100%;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
    .dashboard-date-time-copy{display:grid;gap:4px;white-space:nowrap}
    .dashboard-date-time-date{color:#31573a;font:700 14px/1.2 Inter,sans-serif;letter-spacing:.02em}
    .dashboard-date-time-time{color:#103b20;font:800 21px/1.1 Inter,sans-serif;font-variant-numeric:tabular-nums}
    .top-crumb{
      order:3;
      display:flex;
      align-items:center;
      justify-content:center;
      gap:10px;
      min-width:0;
      margin-inline:auto;
      direction:rtl;
      white-space:nowrap;
      font-size:13px;
    }
    .crumb-home{
      display:flex;
      align-items:center;
      gap:7px;
      padding:5px 13px;
      border:1px solid rgba(193,242,160,.3);
      border-radius:24px;
      background:rgba(255,255,255,.1);
      text-decoration:none;
    }
    .crumb-home:hover{background:rgba(255,255,255,.17)}
    .crumb-home svg,.icon-button svg,.icon svg{width:19px;height:19px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
    .crumb-separator{color:var(--lime-soft);font-size:20px;line-height:1}
    .crumb-firm{max-width:230px;overflow:hidden;text-overflow:ellipsis;color:#e3f3df}
    .top-tools{order:1;display:flex;align-items:center;gap:9px;min-width:0}
    .top-profile-menu{order:5;position:relative;margin-left:4px}
    .top-profile-trigger{min-height:42px;display:flex;align-items:center;gap:8px;padding:4px 11px 4px 5px;border:1px solid rgba(255,255,255,.25);border-radius:24px;background:rgba(255,255,255,.09);color:#fff;cursor:pointer;list-style:none}
    .top-profile-trigger::-webkit-details-marker{display:none}
    .top-profile-trigger:hover,.top-profile-menu[open] .top-profile-trigger{background:rgba(255,255,255,.17)}
    .top-profile-trigger img,.top-profile-avatar{width:32px;height:32px;display:grid;place-items:center;overflow:hidden;border:1px solid rgba(255,255,255,.65);border-radius:50%;background:#c9f49e;color:#145333;object-fit:cover;font:800 13px/1 Inter,sans-serif}
    .top-profile-trigger strong{max-width:160px;overflow:hidden;color:#f2fff1;font:700 13px/1.2 Inter,sans-serif;text-overflow:ellipsis;white-space:nowrap}
    .top-profile-trigger svg{width:16px;height:16px;fill:none;stroke:#d9f3d7;stroke-width:2}
    .top-profile-dropdown{position:absolute;top:calc(100% + 9px);right:0;z-index:30;width:190px;padding:7px;border:1px solid rgba(255,255,255,.12);border-radius:12px;background:#fff;box-shadow:0 12px 30px rgba(0,0,0,.25);color:#24412e}
    .top-profile-dropdown a,.top-profile-dropdown button{width:100%;display:flex;align-items:center;gap:8px;padding:10px;border:0;border-radius:8px;background:transparent;color:#36513e;text-align:left;text-decoration:none;font:700 13px/1.2 Inter,sans-serif;cursor:pointer}
    .top-profile-dropdown a:hover,.top-profile-dropdown button:hover{background:#eff7ef}
    .top-profile-dropdown form{margin:0}
    .icon-button{
      width:35px;
      height:35px;
      flex:0 0 35px;
      display:grid;
      place-items:center;
      padding:0;
      color:#fff;
      border:1px solid rgba(255,255,255,.22);
      border-radius:50%;
      background:rgba(255,255,255,.08);
      transition:background .16s ease,transform .16s ease;
    }
    .icon-button:hover{background:rgba(255,255,255,.2);transform:translateY(-1px)}
    .main-content{width:100%;max-width:1900px;margin:0 auto;padding:18px 1.35% 24px;flex:1}
    .tile-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:11px;margin-bottom:16px}
    .menu-tile{
      min-width:0;
      min-height:92px;
      position:relative;
      display:flex;
      flex-direction:column;
      align-items:center;
      justify-content:center;
      gap:4px;
      padding:8px 7px 11px;
      overflow:hidden;
      color:#fff;
      border:1px solid rgba(131,213,59,.16);
      border-radius:16px;
      background:linear-gradient(145deg,rgba(255,255,255,.055),rgba(255,255,255,.025));
      text-decoration:none;
      text-align:center;
      transition:transform .18s ease,background .18s ease,border-color .18s ease,box-shadow .18s ease;
    }
    .menu-tile::before{
      content:"";
      position:absolute;
      bottom:-25px;
      left:-7%;
      width:114%;
      height:37px;
      border-radius:50% 50% 0 0;
      background:linear-gradient(90deg,#c1ed7f,#62c932);
      opacity:.9;
      transition:bottom .18s ease;
    }
    .menu-tile::after{
      content:"";
      position:absolute;
      right:0;
      bottom:0;
      left:0;
      height:4px;
      background:linear-gradient(90deg,#a4e84e,#55b936);
    }
    .menu-tile:hover,.menu-tile:focus-visible{
      transform:translateY(-2px);
      border-color:rgba(163,230,106,.55);
      background:linear-gradient(145deg,rgba(255,255,255,.1),rgba(255,255,255,.045));
      box-shadow:0 8px 20px rgba(0,0,0,.16);
      outline:none;
    }
    .menu-tile:hover::before,.menu-tile:focus-visible::before{bottom:-19px}
    .tile-icon{position:relative;z-index:1;display:grid;place-items:center;height:34px;color:#08733a}
    .tile-icon svg{width:28px;height:28px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
    .tile-label{position:relative;z-index:1;font-size:15px;font-weight:600;line-height:1.55;color:#fff}
    .hero-banner{
      min-height:240px;
      position:relative;
      overflow:hidden;
      display:flex;
      align-items:center;
      direction:ltr;
      border:1px solid rgba(128,212,59,.12);
      border-radius:17px;
      background:#06421f;
      box-shadow:0 8px 22px rgba(0,0,0,.2);
    }
    .hero-image{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center 52%}
    .hero-shade{
      position:absolute;
      inset:0;
      background:linear-gradient(270deg,rgba(0,48,20,.96) 0%,rgba(0,48,20,.78) 27%,rgba(0,48,20,.12) 65%,rgba(0,48,20,.02) 100%);
    }
    .hero-copy{position:relative;z-index:1;width:min(68%,780px);margin-left:auto;padding:22px 6% 22px 2%;direction:rtl;text-align:right}
    .hero-title{
      max-width:100%;
      overflow-wrap:anywhere;
      margin:0;
      color:#fff;
      font:700 clamp(30px,3.8vw,48px)/2 'Noto Nastaliq Urdu','Jameel Noori Nastaleeq',serif;
      letter-spacing:normal;
      direction:rtl;
      text-align:right;
      text-shadow:0 2px 8px rgba(0,0,0,.28);
    }
    .hero-rule{width:min(90%,420px);height:3px;margin:5px 0 8px auto;background:linear-gradient(270deg,#82e51f,rgba(130,229,31,.08))}
    .hero-address{max-width:100%;margin:0;overflow-wrap:anywhere;color:#fff;font-size:15px;line-height:2.2;direction:rtl;text-align:right;text-shadow:0 2px 5px rgba(0,0,0,.75)}
    .bottom-nav{
      min-height:72px;
      position:fixed;
      z-index:20;
      right:0;
      bottom:0;
      left:0;
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:4px;
      padding:7px 2.1%;
      color:#fff;
      background:linear-gradient(100deg,#003e21,#075b2e 50%,#003c20);
      border-top:3px solid #7bd239;
      box-shadow:0 -5px 18px rgba(0,49,22,.24);
    }
    .bottom-nav::before{
      content:"";
      position:absolute;
      inset:0;
      opacity:.12;
      pointer-events:none;
      background:radial-gradient(ellipse at 0 50%,#8bdc32 0,transparent 17%),radial-gradient(ellipse at 100% 50%,#8bdc32 0,transparent 17%);
    }
    .footer-item{
      position:relative;
      z-index:1;
      flex:1 1 0;
      min-width:0;
      height:49px;
      display:flex;
      align-items:center;
      justify-content:center;
      gap:8px;
      padding:4px 9px;
      color:#fff;
      border:0;
      border-right:1px solid rgba(255,255,255,.32);
      background:transparent;
      text-decoration:none;
      text-align:center;
      white-space:nowrap;
      transition:background .15s ease;
    }
    .footer-item:hover,.footer-item:focus-visible,.footer-item.active{border-radius:11px;background:rgba(255,255,255,.12);outline:none}
    .footer-item:last-of-type{border-right:0}
    .footer-item>span:last-child{overflow:hidden;text-overflow:ellipsis;font-size:14px;font-weight:600}
    .footer-icon{display:grid;place-items:center;flex:0 0 25px}
    .footer-icon svg{width:25px;height:25px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
    .report-crumb{position:relative;z-index:2;flex:1 1 0;min-width:0}
    .report-toggle{width:100%;border-right:0}
    .report-toggle[aria-expanded="true"]{border-radius:11px 11px 0 0;background:rgba(255,255,255,.12)}
    .report-toggle .chevron{width:15px;height:15px;flex:0 0 15px;transition:transform .2s ease}
    .report-toggle[aria-expanded="true"] .chevron{transform:rotate(180deg)}
    .report-menu{
      position:absolute;
      left:0;
      bottom:calc(100% + 13px);
      width:min(440px,calc(100vw - 24px));
      max-height:min(65vh,490px);
      overflow:auto;
      padding:12px;
      border:1px solid rgba(160,220,128,.25);
      border-radius:15px;
      background:linear-gradient(145deg,#0d3821,#082718);
      box-shadow:0 16px 38px rgba(0,0,0,.4);
      opacity:0;
      visibility:hidden;
      pointer-events:none;
      transform:translateY(12px);
      transform-origin:bottom right;
      transition:opacity .2s ease,transform .2s ease,visibility .2s;
    }
    .report-menu.open{opacity:1;visibility:visible;pointer-events:auto;transform:translateY(0)}
    .report-menu-heading{padding:3px 8px 8px;color:#c4e7b6;font-size:13px;font-weight:600}
    .report-menu-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}
    .report-link{
      min-width:0;
      display:flex;
      align-items:center;
      gap:8px;
      padding:8px 10px;
      color:#f2fff0;
      border:1px solid rgba(255,255,255,.07);
      border-radius:9px;
      background:rgba(255,255,255,.045);
      text-decoration:none;
      font-size:13px;
      line-height:1.7;
      transition:background .15s ease,border-color .15s ease;
    }
    .report-link:hover,.report-link:focus-visible{border-color:rgba(157,226,113,.35);background:rgba(255,255,255,.12);outline:none}
    .report-link svg{width:17px;height:17px;flex:0 0 17px;fill:none;stroke:#9fe266;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
    .notice{
      position:fixed;
      z-index:40;
      right:50%;
      bottom:88px;
      max-width:calc(100vw - 24px);
      padding:8px 15px;
      color:#fff;
      border:1px solid rgba(255,255,255,.12);
      border-radius:24px;
      background:#123e25;
      box-shadow:0 5px 15px rgba(0,0,0,.24);
      font-size:12px;
      opacity:0;
      pointer-events:none;
      transform:translate(50%,10px);
      transition:opacity .18s ease,transform .18s ease;
    }
    .notice.show{opacity:1;transform:translate(50%,0)}
    body.light{color:#15281a;background:linear-gradient(180deg,#eaf5e7,#dcebd8)}
    body.light .app-shell{background:linear-gradient(180deg,#eaf5e7,#dcebd8)}
    body.light .menu-tile{color:#17341e;background:linear-gradient(145deg,#fff,#f2f8ee);border-color:#d3e8cb}
    body.light .tile-label{color:#17341e}
    body.light .hero-shade{background:linear-gradient(270deg,rgba(0,48,20,.88) 0%,rgba(0,48,20,.65) 30%,rgba(0,48,20,.08) 72%,transparent 100%)}
    @media(max-width:1050px){
      .tile-grid{grid-template-columns:repeat(4,minmax(0,1fr))}
      .topbar{gap:12px}
      .dashboard-date-time{gap:9px;padding:7px 11px}
      .dashboard-date-time-date{font-size:12px}
      .dashboard-date-time-time{font-size:18px}
    }
    @media(max-width:700px){
      .app-shell{padding-bottom:68px}
      .topbar{min-height:58px;flex-wrap:wrap;padding:7px 12px;gap:7px}
      .brand-mark{width:32px;height:32px;flex-basis:32px}
      .brand-lockup{gap:7px}
      .brand-mark{width:32px;height:32px;flex-basis:32px}
      .contact-prompt{font-size:10px}
      .contact-link{font-size:10px}
      .dashboard-date-time{order:6;flex:0 0 100%;justify-content:center;gap:10px;padding:8px 10px}
      .dashboard-date-time-copy{grid-template-columns:auto auto;align-items:center;column-gap:8px}
      .dashboard-date-time-date{font-size:13px}
      .dashboard-date-time-time{font-size:19px}
      .dashboard-date-time-icon{width:22px;height:22px;flex-basis:22px}
      .top-crumb{gap:5px;font-size:11px}
      .crumb-home{gap:4px;padding:4px 8px}
      .crumb-home svg{width:16px;height:16px}
      .crumb-firm{max-width:95px}
      .top-tools{gap:5px}
      .top-profile-trigger{min-height:34px;gap:5px;padding:2px 6px 2px 3px}
      .top-profile-trigger img,.top-profile-avatar{width:28px;height:28px}
      .top-profile-trigger strong{max-width:72px;font-size:10px}
      .top-profile-trigger>svg{width:13px;height:13px}
      .icon-button{width:30px;height:30px;flex-basis:30px}
      .icon-button svg{width:16px;height:16px}
      .main-content{padding:12px 10px 18px}
      .tile-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:12px}
      .menu-tile{min-height:83px;border-radius:12px}
      .tile-icon{height:28px}
      .tile-icon svg{width:24px;height:24px}
      .tile-label{font-size:12px}
      .hero-banner{min-height:220px;border-radius:13px}
      .hero-copy{width:88%;padding:20px 6% 20px 2%}
      .hero-title{font-size:clamp(24px,6.2vw,38px);line-height:2.1}
      .hero-address{font-size:13px;line-height:2.1}
      .bottom-nav{min-height:66px;padding:6px 6px;gap:1px}
      .footer-item{height:46px;gap:4px;padding:3px 5px}
      .footer-item>span:last-child{font-size:10px}
      .footer-icon{flex-basis:20px}
      .footer-icon svg{width:20px;height:20px}
      .report-toggle .chevron{display:none}
      .report-menu{max-height:58vh;padding:9px}
      .report-link{padding:6px 7px;font-size:11px}
    }
    @media(max-width:420px){
      .top-crumb .crumb-separator,.crumb-firm{display:none}
      .top-crumb{margin-inline:0}
      .crumb-home{padding:5px}
      .crumb-home span{display:none}
      .tile-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
      .hero-copy{width:94%;padding-right:5%}
      .footer-item>span:last-child{font-size:9px}
      .footer-icon{flex-basis:17px}
      .footer-icon svg{width:17px;height:17px}
      .report-menu-grid{grid-template-columns:1fr}
    }
    @media(prefers-reduced-motion:reduce){
      *,*::before,*::after{scroll-behavior:auto!important;transition-duration:.01ms!important}
    }
  </style>
</head>
<body>
  @php
    $bannerAddress = collect([
        $client->address,
        $client->shop_number ? 'دکان نمبر '.$client->shop_number : null,
        $client->city,
    ])->filter()->implode('، ');
    $menuItems = [
        ['label' => 'نیو کھاتہ', 'route' => 'client.portal.accounts.create', 'icon' => 'account'],
        ['label' => 'نیو جنس', 'route' => 'client.portal.items.create', 'icon' => 'item'],
        ['label' => 'سیل مال', 'route' => 'client.portal.bills.sale', 'icon' => 'sale'],
        ['label' => 'بنام رقم', 'route' => 'client.portal.vouchers.debit', 'icon' => 'transfer'],
        ['label' => 'جمع رقم', 'route' => 'client.portal.vouchers.credit', 'icon' => 'cash'],
        ['label' => 'اگراہی جمع', 'route' => 'client.portal.vouchers.agrai', 'icon' => 'cash'],
        ['label' => 'JV جمع/بنام', 'route' => 'client.portal.vouchers.jv', 'icon' => 'transfer'],
        ['label' => 'بل پرنٹ', 'route' => 'client.portal.bills.index', 'icon' => 'document'],
        ['label' => 'تمام سیل بل', 'route' => 'client.portal.bills.sale.all', 'icon' => 'document'],
        ['label' => 'تمام بل', 'route' => 'client.portal.bills.all', 'icon' => 'document'],
        ['label' => 'کھاتہ پارٹی', 'route' => 'client.portal.ledger.party', 'icon' => 'account'],
        ['label' => 'مال کھاتہ', 'route' => 'client.portal.stock.ledger', 'icon' => 'item'],
    ];
    $reportItems = [
        ['label' => 'روزنامچہ', 'route' => 'client.portal.reports.dailybook', 'icon' => 'calendar'],
        ['label' => 'کیش بک', 'route' => 'client.portal.reports.cash', 'icon' => 'cash'],
        ['label' => 'بیلنس شیٹ', 'route' => 'client.portal.reports.balance', 'icon' => 'document'],
        ['label' => 'اگراہی شیٹ', 'route' => 'client.portal.reports.agrai', 'icon' => 'document'],
        ['label' => 'تمام سیل بل', 'route' => 'client.portal.bills.sale.all', 'icon' => 'sale'],
        ['label' => 'تمام بل', 'route' => 'client.portal.bills.all', 'icon' => 'document'],
        ['label' => 'کھاتہ پارٹی', 'route' => 'client.portal.ledger.party', 'icon' => 'account'],
        ['label' => 'بنام کھاتہ', 'route' => 'client.portal.ledger.banam', 'icon' => 'transfer'],
        ['label' => 'مال کھاتہ', 'route' => 'client.portal.stock.ledger', 'icon' => 'item'],
    ];
  @endphp

  <div class="app-shell">
    <header class="topbar">
      <div class="top-tools">
        <button class="icon-button" id="themeButton" type="button" aria-label="تھیم تبدیل کریں" title="تھیم تبدیل کریں">
          <svg viewBox="0 0 24 24"><path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.7 8.7 0 1 0 20.5 15.5Z"/></svg>
        </button>
        <button class="icon-button" id="screenButton" type="button" aria-label="فل اسکرین" title="فل اسکرین">
          <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="14" rx="2"/><path d="M8 21h8M12 18v3"/></svg>
        </button>
      </div>

      <div class="dashboard-date-time" role="group" aria-label="Current date and time in Pakistan Standard Time">
        <span class="dashboard-date-time-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/><path d="M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01"/></svg>
        </span>
        <span class="dashboard-date-time-copy">
          <time class="dashboard-date-time-date" id="dashboard-date" datetime="{{ now('Asia/Karachi')->toIso8601String() }}">
            {{ now('Asia/Karachi')->format('D, d M Y') }}
          </time>
          <time class="dashboard-date-time-time" id="dashboard-time" datetime="{{ now('Asia/Karachi')->toIso8601String() }}">
            {{ now('Asia/Karachi')->format('h:i A') }}
          </time>
        </span>
      </div>

      <nav class="top-crumb" aria-label="صفحے کی جگہ">
        <a class="crumb-home" href="{{ route('client.portal.dashboard', $client->slug) }}">
          <svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1Z"/></svg>
          <span>ڈیش بورڈ</span>
        </a>
        <span class="crumb-separator" aria-hidden="true">‹</span>
        <span class="crumb-firm">مرکزی صفحہ</span>
      </nav>

      <div class="brand-lockup" dir="rtl">
        <a class="brand-mark" href="{{ route('client.portal.dashboard', $client->slug) }}" aria-label="ڈیش بورڈ">
          <img src="{{ asset('images/elemeentra-logo.jpeg') }}" alt="Elemeentra">
        </a>
        <div class="contact-copy">
          <span class="contact-prompt">سافٹ ویئر کے لیے رابطہ کریں</span>
          <a class="contact-link" href="https://wa.me/923260161325" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp پر رابطہ کریں: 03260161325">
            <span>Contact: 03260161325</span>
          </a>
        </div>
      </div>

      <details class="top-profile-menu">
        <summary class="top-profile-trigger">
          @if ($portalProfile['avatar_url'])
            <img src="{{ $portalProfile['avatar_url'] }}" alt="">
          @else
            <span class="top-profile-avatar">{{ mb_strtoupper(mb_substr($portalProfile['name'], 0, 1)) }}</span>
          @endif
          <strong>{{ $portalProfile['name'] }}</strong>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
        </summary>
        <div class="top-profile-dropdown">
          <a href="{{ route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security', 'profile' => 1]) }}">My Profile</a>
          <form method="POST" action="{{ route('client.portal.logout', ['slug' => $client->slug]) }}">@csrf<button type="submit">Log out</button></form>
        </div>
      </details>
    </header>

    <main class="main-content">
      <section class="tile-grid" aria-label="ڈیٹا انٹری اور کام کے صفحات">
        @foreach ($menuItems as $item)
          <a class="menu-tile" href="{{ route($item['route'], $client->slug) }}">
            <span class="tile-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24">
                @if ($item['icon'] === 'account')
                  <circle cx="9" cy="8" r="3.2"/>
                  <path d="M3 20c.5-4 2.5-6 6-6s5.5 2 6 6M18 7v8M14 11h8"/>
                @elseif ($item['icon'] === 'item')
                  <path d="M3 7h18l-1.4 13H4.4L3 7Z"/>
                  <path d="M8 7V5a4 4 0 0 1 8 0v2M9 11h6"/>
                @elseif ($item['icon'] === 'sale')
                  <rect x="2.5" y="4" width="19" height="13" rx="2"/>
                  <path d="M8 21h8M12 17v4"/>
                @elseif ($item['icon'] === 'transfer')
                  <path d="M4 8h14M14 4l4 4-4 4M20 16H6M10 12l-4 4 4 4"/>
                @elseif ($item['icon'] === 'cash')
                  <ellipse cx="10" cy="5" rx="6" ry="2.5"/>
                  <path d="M4 5v5c0 1.4 2.7 2.5 6 2.5s6-1.1 6-2.5V5M4 10v5c0 1.4 2.7 2.5 6 2.5M18 9v11M14 15h8"/>
                @else
                  <path d="M6 3h9l4 4v14H6zM14 3v5h5M9 12h7M9 16h7"/>
                @endif
              </svg>
            </span>
            <span class="tile-label">{{ $item['label'] }}</span>
          </a>
        @endforeach
      </section>

      <section class="hero-banner" aria-label="{{ $client->name }}">
        <img class="hero-image" src="{{ asset('images/client-dashboard-market-banner.png') }}" alt="">
        <div class="hero-shade"></div>
        <div class="hero-copy">
          <h1 class="hero-title">{{ $client->name }}</h1>
          <div class="hero-rule" aria-hidden="true"></div>
          @if ($bannerAddress)
            <p class="hero-address">{{ $bannerAddress }}</p>
          @endif
        </div>
      </section>
    </main>

    <footer class="bottom-nav" aria-label="فوری نیویگیشن">
      <a class="footer-item active" href="{{ route('client.portal.dashboard', $client->slug) }}">
        <span class="footer-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1Z"/></svg></span>
        <span>ڈیش بورڈ</span>
      </a>
      <a class="footer-item" href="{{ route('client.portal.settings', $client->slug) }}">
        <span class="footer-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12.22 2h-.44a2 2 0 0 0-2 1.72l-.12.85a2 2 0 0 1-1 1.73l-.72.42a2 2 0 0 1-1.99 0l-.73-.42a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.72.42a2 2 0 0 1 1 1.73v.84a2 2 0 0 1-1 1.73l-.72.42a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.73-.42a2 2 0 0 1 1.99 0l.72.42a2 2 0 0 1 1 1.73l.12.85a2 2 0 0 0 2 1.72h.44a2 2 0 0 0 2-1.72l.12-.85a2 2 0 0 1 1-1.73l.72-.42a2 2 0 0 1 1.99 0l.73.42a2 2 0 0 0 2.73-.73l.22-.38a2 2 0 0 0-.73-2.73l-.72-.42a2 2 0 0 1-1-1.73v-.84a2 2 0 0 1 1-1.73l.72-.42a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.73.42a2 2 0 0 1-1.99 0l-.72-.42a2 2 0 0 1-1-1.73l-.12-.85A2 2 0 0 0 12.22 2Z"/><circle cx="12" cy="12" r="3"/></svg></span>
        <span>Settings</span>
      </a>
      <a class="footer-item" href="{{ route('client.portal.analysis', $client->slug) }}">
        <span class="footer-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="m7 14 4-4 4 3 6-7"/></svg></span>
        <span>Analysis</span>
      </a>

      <div class="report-crumb">
        <button class="footer-item report-toggle" id="reportToggle" type="button" aria-expanded="false" aria-controls="reportMenu">
          <span class="footer-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5"/></svg></span>
          <span>Reports</span>
          <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
        </button>

        <nav class="report-menu" id="reportMenu" aria-label="تمام رپورٹس">
          <div class="report-menu-heading">تمام رپورٹس</div>
          <div class="report-menu-grid">
            @foreach ($reportItems as $item)
              <a class="report-link" href="{{ route($item['route'], $client->slug) }}">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                  @if ($item['icon'] === 'calendar')
                    <path d="M6 3v3M18 3v3M4 7h16v14H4zM8 11h3M8 15h8"/>
                  @elseif ($item['icon'] === 'cash')
                    <ellipse cx="12" cy="6" rx="8" ry="3"/>
                    <path d="M4 6v12c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12c0 1.7 3.6 3 8 3"/>
                  @elseif ($item['icon'] === 'sale')
                    <path d="M4 7h16l-1 13H5L4 7ZM8 7V5a4 4 0 0 1 8 0v2"/>
                  @elseif ($item['icon'] === 'account')
                    <circle cx="9" cy="8" r="3.2"/>
                    <path d="M3 20c.5-4 2.5-6 6-6s5.5 2 6 6M18 7v8M14 11h8"/>
                  @elseif ($item['icon'] === 'transfer')
                    <path d="M4 8h14M14 4l4 4-4 4M20 16H6M10 12l-4 4 4 4"/>
                  @elseif ($item['icon'] === 'item')
                    <path d="M3 7h18l-1.4 13H4.4L3 7ZM8 7V5a4 4 0 0 1 8 0v2"/>
                  @else
                    <circle cx="12" cy="12" r="3"/>
                    <path d="m19.4 15 .1.1 1.1.9-1.5 2.6-1.3-.5a7.7 7.7 0 0 1-1.5.9l-.2 1.4h-3l-.2-1.4a7.7 7.7 0 0 1-1.5-.9l-1.3.5-1.5-2.6 1.1-.9a7.3 7.3 0 0 1 0-1.8l-1.1-.9 1.5-2.6 1.3.5a7.7 7.7 0 0 1 1.5-.9l.2-1.4h3l.2 1.4a7.7 7.7 0 0 1 1.5.9l1.3-.5 1.5 2.6-1.1.9a7.3 7.3 0 0 1 0 1.8Z"/>
                  @endif
                </svg>
                <span>{{ $item['label'] }}</span>
              </a>
            @endforeach
          </div>
        </nav>
      </div>
    </footer>
  </div>
  <div class="notice" id="screenNotice" role="status" aria-live="polite"></div>

  <script>
    (() => {
      const dateDisplay = document.getElementById('dashboard-date');
      const timeDisplay = document.getElementById('dashboard-time');
      const pakistanTimeZone = 'Asia/Karachi';

      if (dateDisplay && timeDisplay) {
        const updateDashboardClock = () => {
          const now = new Date();
          const timestamp = now.toISOString();
          dateDisplay.dateTime = timestamp;
          timeDisplay.dateTime = timestamp;
          dateDisplay.textContent = new Intl.DateTimeFormat('en-GB', {
            timeZone: pakistanTimeZone,
            weekday: 'short',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
          }).format(now);
          timeDisplay.textContent = new Intl.DateTimeFormat('en-US', {
            timeZone: pakistanTimeZone,
            hour: '2-digit',
            minute: '2-digit',
            hour12: true,
          }).format(now);
        };

        updateDashboardClock();
        window.setInterval(updateDashboardClock, 15000);
      }

      const reportToggle = document.getElementById('reportToggle');
      const reportMenu = document.getElementById('reportMenu');
      const themeButton = document.getElementById('themeButton');
      const screenButton = document.getElementById('screenButton');
      const screenNotice = document.getElementById('screenNotice');
      let noticeTimer;

      function showNotice(message) {
        screenNotice.textContent = message;
        screenNotice.classList.add('show');
        clearTimeout(noticeTimer);
        noticeTimer = setTimeout(() => screenNotice.classList.remove('show'), 2400);
      }

      function setReportMenuOpen(isOpen) {
        reportToggle.setAttribute('aria-expanded', String(isOpen));
        reportMenu.classList.toggle('open', isOpen);
      }

      reportToggle.addEventListener('click', () => {
        setReportMenuOpen(reportToggle.getAttribute('aria-expanded') !== 'true');
      });

      document.addEventListener('click', (event) => {
        if (!event.target.closest('.report-crumb')) {
          setReportMenuOpen(false);
        }
      });

      document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && reportToggle.getAttribute('aria-expanded') === 'true') {
          setReportMenuOpen(false);
          reportToggle.focus();
        }
      });

      themeButton.addEventListener('click', () => {
        document.body.classList.toggle('light');
      });

      screenButton.addEventListener('click', async () => {
        try {
          if (!document.fullscreenElement) {
            await document.documentElement.requestFullscreen();
          } else {
            await document.exitFullscreen();
          }
        } catch {
          showNotice('فل اسکرین اس براؤزر میں دستیاب نہیں');
        }
      });
    })();
  </script>
</body>
</html>
