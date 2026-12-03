<!DOCTYPE html>
<html lang="{{ $page === 'settings' ? 'en' : 'ur' }}" dir="{{ $page === 'settings' ? 'ltr' : 'rtl' }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $page === 'settings' ? 'Settings — Client Workspace' : $title.' — '.$client->name }}</title>
  @if ($page === 'settings')
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  @else
    <link href="https://fonts.googleapis.com/css2?family=Noto+Nastaliq+Urdu:wght@400;700&display=swap" rel="stylesheet">
  @endif
  <style>
    *{box-sizing:border-box}body{margin:0;background:#eef5fb;color:#17233b;font-family:'Noto Nastaliq Urdu',serif}
    header{background:#0d47a1;color:#fff;padding:12px 22px;display:flex;align-items:center;gap:18px}
    header a{color:#fff;text-decoration:none}header strong{margin-inline-end:auto}
    main{max-width:1180px;margin:24px auto;padding:0 16px}.card{background:#fff;border-radius:10px;padding:20px;margin-bottom:18px;box-shadow:0 2px 9px #102e4b12}
    h1{font-size:23px;margin:0 0 16px;color:#0d47a1}h2{font-size:18px;margin:0 0 14px}
    .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px}
    label{display:block;font-weight:bold;font-size:14px}input,select,textarea{width:100%;margin-top:5px;padding:9px;border:1px solid #bdc9d6;border-radius:6px;font:inherit;font-size:14px}
    button,.button{border:0;border-radius:6px;background:#1565c0;color:#fff;padding:9px 16px;font:inherit;cursor:pointer;text-decoration:none;display:inline-block}
    .muted{color:#617286;font-size:13px}.notice{padding:10px 14px;border-radius:6px;margin-bottom:12px;background:#e8f5e9;color:#216b2c}
    .errors{background:#ffebee;color:#a21c2c;padding:10px 14px;border-radius:6px;margin-bottom:12px}.errors ul{margin:4px 0}
    .table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;white-space:nowrap}th,td{padding:9px 11px;text-align:right;border-bottom:1px solid #e3eaf0}th{background:#e8f1fa;color:#0d47a1}
    .actions{display:flex;gap:8px;align-items:center;margin-top:16px}.check{display:flex;align-items:center;gap:8px;margin-top:12px}.check input{width:auto;margin:0}
    @media(max-width:600px){header{flex-wrap:wrap}main{margin-top:14px;padding:0 10px}.card{padding:14px}}
    @if ($page === 'settings')
      body.settings-page{min-width:320px;background:#f1f6f2;color:#1d2b24;font-family:Manrope,Inter,Arial,sans-serif}
      .settings-header{position:sticky;top:0;z-index:20;min-height:64px;display:flex;align-items:center;gap:18px;padding:10px clamp(16px,3vw,42px);background:linear-gradient(100deg,#064b29,#08713a 58%,#064b29);border-bottom:1px solid #ffffff24;box-shadow:0 4px 16px #042c1740;color:#fff}
      .settings-header a{display:inline-flex;align-items:center;gap:8px;color:#edffe9;text-decoration:none;font-size:14px;font-weight:700}
      .settings-header a:hover{text-decoration:underline}
      .settings-header svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
      .settings-header strong{margin-inline-end:auto;font-size:16px;letter-spacing:.01em}
      .settings-header form{margin:0}
      .settings-header button{padding:8px 13px;border:1px solid #ffffff46;border-radius:9px;background:#ffffff16;color:#fff;font:700 13px Manrope,Inter,sans-serif}
      .settings-profile-menu{position:relative;margin-left:auto}
      .settings-profile-trigger{min-height:42px;display:flex;align-items:center;gap:9px;padding:4px 11px 4px 5px;border:1px solid #ffffff40;border-radius:24px;background:#ffffff12;color:#fff;cursor:pointer;list-style:none}
      .settings-profile-trigger::-webkit-details-marker{display:none}
      .settings-profile-trigger:hover,.settings-profile-menu[open] .settings-profile-trigger{background:#ffffff24}
      .settings-profile-trigger img,.settings-profile-avatar{width:32px;height:32px;display:grid;place-items:center;overflow:hidden;border:1px solid #ffffff80;border-radius:50%;background:#c9f49e;color:#145333;object-fit:cover;font:800 13px/1 Manrope,Inter,sans-serif}
      .settings-profile-trigger strong{max-width:180px;overflow:hidden;color:#f2fff1;font:700 13px/1.2 Manrope,Inter,sans-serif;text-overflow:ellipsis;white-space:nowrap}
      .settings-profile-trigger svg{width:16px;height:16px;stroke:#d9f3d7}
      .settings-profile-dropdown{position:absolute;top:calc(100% + 9px);right:0;z-index:30;width:210px;padding:7px;border:1px solid #dfe9df;border-radius:12px;background:#fff;box-shadow:0 12px 30px #0e2b1d25}
      .settings-profile-dropdown a,.settings-profile-dropdown button{width:100%;display:flex;align-items:center;gap:9px;padding:10px;border:0;border-radius:8px;background:transparent;color:#36513e;text-align:left;text-decoration:none;font:700 13px Manrope,Inter,sans-serif;cursor:pointer}
      .settings-profile-dropdown a:hover,.settings-profile-dropdown button:hover{background:#eff7ef;text-decoration:none}
      .settings-profile-dropdown svg{width:17px;height:17px;stroke:#43845a}
      .settings-profile-dropdown form{margin:0}
      .settings-main{width:100%;max-width:none;margin:0;padding:0}
      .settings-main>.errors,.settings-content>.errors{border:1px solid #f3b4ad;background:#fff0ee;color:#8f2c23;font:14px/1.5 Inter,sans-serif}
      .settings-main>.notice,.settings-content>.notice{border:1px solid #b9dfbd;background:#eaf7eb;color:#205d2b;font:14px/1.5 Inter,sans-serif}
      .settings-page-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;margin-bottom:20px}
      .settings-page-heading h1{margin:0;color:#173c27;font:700 clamp(23px,2.5vw,30px)/1.2 Inter,sans-serif}
      .settings-page-heading p{margin:7px 0 0;color:#708075;font:14px/1.5 Inter,sans-serif}
      .settings-layout{width:100%;display:grid;grid-template-columns:270px minmax(0,1fr);align-items:stretch;gap:0;min-height:calc(100vh - 64px)}
      .settings-layout-profile-only{grid-template-columns:minmax(0,1fr)}
      .settings-sidebar{position:sticky;top:64px;height:calc(100vh - 64px);max-height:calc(100vh - 64px);overflow:auto;padding:20px 14px;border:0;border-right:1px solid #dfe9df;border-radius:0;background:#fff;box-shadow:2px 0 14px #122c1708}
      .settings-sidebar-label{padding:7px 10px 11px;color:#8a998e;font:700 10px/1.3 Inter,sans-serif;letter-spacing:.12em;text-transform:uppercase}
      .settings-nav{display:grid;gap:4px}
      .settings-nav a{min-height:45px;display:flex;align-items:center;gap:11px;padding:10px 11px;border:1px solid transparent;border-radius:10px;color:#47574c;text-decoration:none;font:600 14px/1.3 Manrope,Inter,sans-serif;transition:background .16s ease,color .16s ease,border-color .16s ease}
      .settings-nav a:hover{background:#f3f8f2;color:#12643a}
      .settings-nav a.active{border-color:#d6ead7;background:#eaf5e9;color:#0b6737;font-weight:700}
      .settings-nav-icon{width:18px;height:18px;flex:0 0 18px;color:#789181}
      .settings-nav a.active .settings-nav-icon{color:#168343}
      .settings-nav-icon svg{width:100%;height:100%;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
      .settings-content{width:100%;min-width:0;padding:28px clamp(18px,2vw,34px) 48px}
      .settings-content>form,.settings-content>.settings-card{width:100%;max-width:none}
      .settings-section-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin:2px 2px 22px}
      .settings-section-heading h2{display:flex;align-items:center;gap:13px;margin:0;color:#17633b;font:800 clamp(25px,2.2vw,31px)/1.25 Manrope,Inter,sans-serif}
      .settings-section-heading p{max-width:900px;margin:8px 0 0 52px;color:#66786b;font:500 15px/1.6 Manrope,Inter,sans-serif}
      .settings-section-icon{width:40px;height:40px;display:grid;place-items:center;border:1px solid #cfe7d2;border-radius:12px;background:linear-gradient(145deg,#e7f7e8,#f4fbf2);color:#13834a;box-shadow:0 4px 10px #19743b12}
      .settings-section-icon svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
      .settings-card{width:100%;margin-bottom:20px;padding:26px;border:1px solid #dce8dd;border-radius:16px;background:#fff;box-shadow:0 8px 24px #173a1f0d}
      .settings-card h3{display:flex;align-items:center;gap:10px;margin:0 0 7px;color:#175d39;font:800 18px/1.4 Manrope,Inter,sans-serif}
      .settings-card h3:before{content:"";width:8px;height:8px;flex:0 0 8px;border-radius:3px;background:linear-gradient(135deg,#62bb58,#0a7941);box-shadow:0 0 0 4px #eaf6e9}
      .settings-card>p{margin:0 0 20px;color:#6b7b70;font:500 14px/1.6 Manrope,Inter,sans-serif}
      .settings-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px 18px}
      .settings-field{display:block;min-width:0;color:#344a3a;font:700 14px/1.4 Manrope,Inter,sans-serif}
      .settings-field>span{display:flex;align-items:center;gap:6px;margin-bottom:7px}
      .settings-field input,.settings-field select,.settings-field textarea{width:100%;min-height:46px;margin:0;padding:11px 13px;border:1px solid #cfddd1;border-radius:10px;outline:none;background:#fff;color:#23372a;font:500 14px/1.5 Manrope,Inter,sans-serif;transition:border-color .15s ease,box-shadow .15s ease}
      .settings-field textarea{min-height:105px;resize:vertical}
      .settings-field input:focus,.settings-field select:focus,.settings-field textarea:focus{border-color:#3a9a58;box-shadow:0 0 0 3px #1594471c}
      .settings-field input:disabled,.settings-field select:disabled{background:#f2f5f2;color:#78857b}
      .settings-help{display:block;margin-top:7px;color:#78877c;font:500 12px/1.5 Manrope,Inter,sans-serif}
      .settings-password-field{position:relative}
      .settings-password-field input{padding-right:46px}
      .settings-password-toggle{position:absolute;top:31px;right:9px;width:34px;height:34px;display:grid;place-items:center;border:0;border-radius:8px;background:transparent;color:#738277;cursor:pointer}
      .settings-password-toggle:hover{background:#eff6ef;color:#17633b}
      .settings-password-toggle:focus-visible{outline:2px solid #3a9a58;outline-offset:1px}
      .settings-password-toggle svg{width:19px;height:19px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
      .settings-password-toggle [hidden],
      .settings-password-toggle:not([data-password-visible="true"]) [data-password-eye-closed],
      .settings-password-toggle[data-password-visible="true"] [data-password-eye-open]{display:none!important}
      .settings-password-toggle[data-password-visible="true"] [data-password-eye-closed]{display:block!important}
      .settings-password-field input[type="password"]::-ms-reveal,.settings-password-field input[type="password"]::-ms-clear{display:none}
      .settings-form-errors{margin:0 0 16px;padding:12px 14px;border:1px solid #f3b4ad;border-radius:10px;background:#fff0ee;color:#8f2c23;font:14px/1.5 Inter,sans-serif}
      .settings-form-errors strong{display:block;margin-bottom:5px;font-weight:800}
      .settings-form-errors ul{margin:0;padding-left:20px}
      .settings-checks{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
      .settings-check{min-height:46px;display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid #e1e9e1;border-radius:10px;background:#fbfdfb;color:#405046;font:500 12px/1.4 Inter,sans-serif}
      .settings-check input{width:16px;height:16px;margin:0;accent-color:#168343}
      .settings-lock-note,.settings-info-note,.settings-warning-note{display:flex;align-items:flex-start;gap:9px;margin-bottom:16px;padding:12px 14px;border:1px solid #eadca9;border-radius:10px;background:#fff9e7;color:#705b20;font:12px/1.5 Inter,sans-serif}
      .settings-info-note{border-color:#cfe3d2;background:#f2faf2;color:#45614b}
      .settings-warning-note{border-color:#efcfaa;background:#fff7ec;color:#765323}
      .settings-lock-note strong,.settings-info-note strong,.settings-warning-note strong{font-weight:700}
      .settings-actions{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:9px;margin-top:19px;padding-top:16px;border-top:1px solid #edf1ed}
      .settings-btn{min-height:40px;display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:9px 15px;border:1px solid #d1dbd2;border-radius:9px;background:#fff;color:#405147;text-decoration:none;font:600 12px/1 Inter,sans-serif;cursor:pointer}
      .settings-btn:hover{background:#f4f8f4}
      .settings-btn-primary{border-color:#15743b;background:#168343;color:#fff}
      .settings-btn-primary:hover{background:#0d7137}
      .settings-btn:disabled{opacity:.55;cursor:not-allowed}
      .settings-table-wrap{overflow:auto;border:1px solid #e4ebe4;border-radius:10px}
      .settings-table{width:100%;border-collapse:collapse;white-space:nowrap}
      .settings-table th,.settings-table td{padding:11px 12px;border-bottom:1px solid #edf1ed;text-align:left;vertical-align:middle}
      .settings-table th{background:#f6faf6;color:#78877b;font:700 10px/1.3 Inter,sans-serif;letter-spacing:.08em;text-transform:uppercase}
      .settings-table td{color:#35463a;font:500 12px/1.4 Inter,sans-serif}
      .settings-table tr:last-child td{border-bottom:0}
      .settings-table .settings-field input,.settings-table .settings-field select{min-width:120px;min-height:37px;padding:8px 9px}
      .settings-badge{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:99px;background:#eaf5e9;color:#176b3a;font:700 10px/1 Inter,sans-serif}
      .settings-badge.warning{background:#fff4dc;color:#88621d}
      .settings-status{width:8px;height:8px;border-radius:50%;background:#21a454}
      .settings-badge.warning .settings-status{background:#e2a72f}
      .settings-logo-preview{width:100%;height:190px;display:grid;place-items:center;overflow:hidden;border:1px dashed #a9cbb0;border-radius:14px;background:linear-gradient(145deg,#f7fbf7,#eff7ef);color:#74877a;font:600 15px Manrope,Inter,sans-serif}
      .settings-logo-preview img{width:100%;height:100%;object-fit:contain}
      .settings-avatar-preview{width:112px;height:112px;display:grid;place-items:center;overflow:hidden;border:2px solid #d5e8d7;border-radius:50%;background:linear-gradient(145deg,#eff8ef,#e3f2e4);color:#276442;font:800 36px/1 Manrope,Inter,sans-serif}
      .settings-avatar-preview img{width:100%;height:100%;object-fit:cover}
      .settings-field>.settings-avatar-preview{display:grid;place-items:center;margin:0 0 10px;text-align:center;line-height:1}
      .settings-audit-list{display:grid;gap:9px}
      .settings-audit-item{display:grid;gap:12px;padding:16px;border:1px solid #e7eee7;border-radius:11px;background:#fcfdfc;color:#647268;font:12px/1.45 Inter,sans-serif}
      .settings-audit-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}
      .settings-audit-actor{display:grid;gap:4px}
      .settings-audit-actor strong{color:#2c4935;font:700 13px/1.35 Inter,sans-serif}
      .settings-audit-actor span,.settings-audit-heading time{color:#7b887e;font:500 11px/1.4 Inter,sans-serif}
      .settings-audit-changes{display:grid;gap:7px}
      .settings-audit-change{display:grid;grid-template-columns:minmax(120px,.8fr) minmax(0,1fr) 20px minmax(0,1fr);align-items:center;gap:10px;padding:10px;border-bottom:1px solid #edf1ed;background:#fff}
      .settings-audit-change strong{color:#465a4a;font:700 11px/1.4 Inter,sans-serif}
      .settings-audit-value{overflow-wrap:anywhere;color:#647268;font:500 11px/1.5 Inter,sans-serif}
      .settings-audit-arrow{color:#258449;text-align:center;font:700 15px/1 Inter,sans-serif}
      .settings-health-tabs{display:flex;gap:8px;margin-bottom:18px;padding-bottom:10px;border-bottom:1px solid #e4ebe4}
      .settings-health-tab{padding:9px 14px;border:1px solid transparent;border-radius:9px;color:#65756a;text-decoration:none;font:700 13px/1.2 Manrope,Inter,sans-serif}
      .settings-health-tab:hover{background:#f3f8f2;color:#17633b}
      .settings-health-tab.active{border-color:#d6ead7;background:#eaf5e9;color:#0b6737}
      .settings-health-list{display:grid;gap:9px}
      .settings-health-item{display:grid;grid-template-columns:150px minmax(0,1fr) auto;align-items:center;gap:12px;padding:12px;border:1px solid #e7eee7;border-radius:10px}
      .settings-health-item strong{color:#324638;font:600 12px/1.4 Inter,sans-serif}
      .settings-health-item span{color:#77847a;font:12px/1.45 Inter,sans-serif}
      .settings-inline{display:flex;align-items:center;gap:8px}
      .settings-inline .settings-field{flex:1}
      .settings-profile-grid{display:grid;grid-template-columns:minmax(230px,280px) minmax(0,1fr);align-items:start;gap:30px}
      .settings-profile-logo{padding:20px;border:1px solid #d7e7d8;border-radius:14px;background:#f8fbf8}
      .settings-profile-logo .settings-logo-preview{margin-bottom:16px}
      .settings-profile-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px 22px}
      .settings-profile-fields>.settings-field:last-child{grid-column:1/-1}
      .settings-contact-list{display:grid;gap:12px}
      .settings-contact-card{padding:16px;border:1px solid #e3ebe3;border-radius:11px;background:#fbfdfb}
      .settings-contact-title{margin:0 0 13px;color:#516555;font:700 11px/1.4 Inter,sans-serif;letter-spacing:.08em;text-transform:uppercase}
      .settings-contact-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
      .settings-contact-options{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
      .settings-contact-options .settings-check{min-height:38px;padding:8px 10px}
      .settings-user-avatar{width:42px;height:42px;display:grid;place-items:center;overflow:hidden;border:1px solid #e1e9e1;border-radius:50%;background:#f4f8f4;color:#617466;font:700 13px/1 Manrope,Inter,sans-serif}
      .settings-user-avatar img{width:100%;height:100%;object-fit:cover}
      .settings-user-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-bottom:20px}
      .settings-user-summary-card{min-height:112px;display:grid;align-content:space-between;gap:12px;padding:20px;border:1px solid #dce8dd;border-radius:15px;background:linear-gradient(145deg,#fff,#f8fbf8);box-shadow:0 6px 18px #173a1f0a}
      .settings-user-summary-label{color:#64766a;font:700 13px/1.35 Manrope,Inter,sans-serif}
      .settings-user-summary-count{color:#17633b;font:800 30px/1 Inter,Manrope,sans-serif;font-variant-numeric:tabular-nums}
      .settings-user-summary-card.inactive .settings-user-summary-count{color:#ad7623}
      .settings-user-summary-card.admin .settings-user-summary-count{color:#6657ad}
      .settings-user-section-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:18px}
      .settings-user-section-heading h3{margin:0}
      .settings-user-section-heading h3:before{content:none}
      .settings-user-section-heading>.settings-btn svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
      .settings-user-workspace-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:18px;align-items:start}
      .settings-user-table{min-width:0}
      .settings-user-form-backdrop{position:fixed;inset:0;z-index:60;display:block;border:0;background:rgba(7,24,14,.48);backdrop-filter:blur(2px);opacity:0;visibility:hidden;transition:opacity .45s ease,visibility 0s linear .45s}
      .settings-user-form-panel{position:fixed;inset:0 0 0 auto;z-index:61;width:min(50vw,760px);min-width:480px;height:100dvh;max-height:100dvh;overflow-y:auto;margin:0;padding:clamp(24px,3vw,40px);border:0;border-left:1px solid #dce8dd;border-radius:18px 0 0 18px;background:#fff;box-shadow:-18px 0 50px #102e4b30;transform:translateX(105%);visibility:hidden;will-change:transform;transition:transform .62s cubic-bezier(.22,.75,.18,1),visibility 0s linear .62s}
      .user-drawer-open .settings-user-form-backdrop{opacity:1;visibility:visible;transition:opacity .45s ease}
      .user-drawer-open .settings-user-form-panel{transform:translateX(0);visibility:visible;transition:transform .62s cubic-bezier(.22,.75,.18,1),visibility 0s}
      .settings-user-form-title{display:flex;align-items:center;justify-content:space-between;gap:14px}
      .settings-user-form-title h4{margin:0 0 6px;color:#175d39;font:800 21px/1.4 Manrope,Inter,sans-serif}
      .settings-user-form-close{width:38px;height:38px;flex:0 0 38px;display:grid;place-items:center;border:1px solid #dce8dd;border-radius:10px;background:#fff;color:#526357}
      .settings-user-form-close:hover{background:#f2f8f2;color:#17633b}
      .settings-user-form-close svg{width:19px;height:19px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round}
      .user-drawer-open{overflow:hidden}
      .settings-user-workspace-grid .settings-profile-grid{grid-template-columns:1fr;gap:18px}
      .settings-user-workspace-grid .settings-profile-fields{grid-template-columns:1fr;gap:14px}
      .settings-user-form-panel>p{margin:0 0 18px;color:#6b7b70;font:500 13px/1.5 Manrope,Inter,sans-serif}
      .settings-user-form-panel .settings-field[hidden]{display:none}
      @media(max-width:760px){.settings-user-summary{grid-template-columns:1fr;gap:10px}.settings-user-summary-card{min-height:88px;padding:15px}}
      @media(max-width:720px){.settings-user-form-panel{width:100vw;min-width:0;border-radius:0;padding:22px 16px}.settings-audit-change{grid-template-columns:minmax(90px,.8fr) minmax(0,1fr) 18px minmax(0,1fr);gap:7px}}
      .settings-user-row{display:flex;align-items:center;gap:10px}
      .settings-user-name{display:grid;gap:3px}
      .settings-user-name strong{color:#183e2a;font:800 14px/1.35 Manrope,Inter,sans-serif}
      .settings-user-name small{color:#839086;font:11px/1.35 Inter,sans-serif}
      .settings-user-actions{display:flex;justify-content:flex-end;align-items:center}
      .settings-user-actions form{margin:0}
      .settings-role-badge{display:inline-flex;padding:6px 10px;border:1px solid #d5e8d9;border-radius:20px;background:#edf8ef;color:#207044;font:800 11px/1.2 Manrope,Inter,sans-serif}
      .settings-user-row-menu{position:relative}
      .settings-user-menu-trigger{width:36px;height:36px;display:grid;place-items:center;padding:0;border:1px solid #e1e9e1;border-radius:10px;background:#fff;color:#587160}
      .settings-user-menu-trigger:hover,.settings-user-row-menu[open] .settings-user-menu-trigger{border-color:#b9d8bf;background:#eff8f0;color:#17633b}
      .settings-user-menu-trigger svg{width:19px;height:19px;fill:currentColor}
      .settings-user-menu{position:fixed;top:0;left:0;z-index:100;min-width:180px;display:none;gap:3px;padding:6px;border:1px solid #e0e9e0;border-radius:11px;background:#fff;box-shadow:0 12px 28px #102e4b20}
      .settings-user-menu.is-floating{display:grid}
      .settings-user-row-menu summary{cursor:pointer}
      .settings-user-section-heading h3{font-size:20px;font-weight:800}
      .settings-user-table .settings-table th{padding:14px 14px;background:#f5f8f6;color:#263a2d;font:800 13px/1.35 Manrope,Inter,sans-serif;letter-spacing:.055em}
      .settings-user-table .settings-table td{padding:14px;color:#2d4033;font:600 14px/1.5 Manrope,Inter,sans-serif}
      .settings-user-name strong{font-size:16px;font-weight:800}
      .settings-user-name small{font-size:13px}
      .settings-user-name strong .settings-badge{font:700 11px/1 Inter,sans-serif}
      .settings-user-table .settings-role-badge{padding:7px 12px;font-size:13px}
      .settings-user-table .settings-role-badge.role-owner{border-color:#f2c9df;background:#fde8f2;color:#b53272}
      .settings-user-table .settings-role-badge.role-admin{border-color:#f2c1c1;background:#fde8e8;color:#bd3535}
      .settings-user-table .settings-role-badge.role-manager{border-color:#f3d0a8;background:#fff0dc;color:#a95a11}
      .settings-user-table .settings-role-badge.role-staff{border-color:#f0df9e;background:#fff8d8;color:#8a6a00}
      .settings-user-table .settings-role-badge.role-data-entry-operator{border-color:#bfe4c8;background:#e6f7e9;color:#23743e}
      .settings-user-table .settings-badge{padding:6px 10px;font-size:12px}
      .settings-user-menu button,.settings-user-menu form button{width:100%;display:block;padding:9px 10px;border:0;border-radius:7px;background:transparent;color:#33483a;text-align:left;font:700 12px Manrope,Inter,sans-serif;cursor:pointer}
      .settings-user-menu button:hover,.settings-user-menu form button:hover{background:#f0f7f0}
      .settings-user-menu .danger{color:#b43e3e}
      .settings-user-menu form{margin:0}
      .settings-table tbody tr{transition:background .16s ease}
      .settings-table tbody tr:hover{background:#f8fbf8}
      .settings-table tbody tr:nth-child(4n+1) .settings-user-avatar{border-color:#cae9d2;background:#e8f7eb;color:#17633b}
      .settings-table tbody tr:nth-child(4n+2) .settings-user-avatar{border-color:#d8d1f4;background:#f0edff;color:#6954ad}
      .settings-table tbody tr:nth-child(4n+3) .settings-user-avatar{border-color:#f0d7b6;background:#fff4e5;color:#a3661c}
      .settings-table tbody tr:nth-child(4n) .settings-user-avatar{border-color:#cfe2f3;background:#eaf4ff;color:#386b9d}
      .settings-divider{height:1px;margin:18px 0;border:0;background:#edf1ed}
      .sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
      .firm-report-contacts{display:flex;flex-wrap:wrap;gap:8px 18px;padding:12px 16px;border:1px solid #dfe8df;border-radius:10px;background:#fff;color:#405046;font:13px/1.5 Inter,sans-serif}
      .portal-profile-link{display:inline-flex;align-items:center;gap:8px;color:#fff;text-decoration:none}
      .portal-profile-link img,.portal-profile-link>span{width:32px;height:32px;display:grid;place-items:center;overflow:hidden;border:1px solid #ffffff80;border-radius:50%;background:#c9f49e;color:#145333;object-fit:cover;font:800 13px/1 Manrope,Inter,sans-serif}
      .portal-profile-link:hover{text-decoration:underline}
      .settings-section-heading[data-section="regional"] .settings-section-icon{border-color:#cfdef4;background:#edf3ff;color:#456fcc}
      .settings-section-heading[data-section="accounting"] .settings-section-icon{border-color:#f1ddbd;background:#fff7e9;color:#b2761d}
      .settings-section-heading[data-section="bill_design"] .settings-section-icon{border-color:#edd5e8;background:#fff1fa;color:#a34183}
      .settings-section-heading[data-section="users_security"] .settings-section-icon{border-color:#d8d1f4;background:#f3f0ff;color:#7057bd}
      .settings-section-heading[data-section="printing"] .settings-section-icon{border-color:#cce7ed;background:#edfafc;color:#267e91}
      .settings-section-heading[data-section="backup"] .settings-section-icon{border-color:#d7dfc2;background:#f6f9e9;color:#728b2f}
      .settings-section-heading[data-section="notifications"] .settings-section-icon{border-color:#f0d7c8;background:#fff4ed;color:#c36e3b}
      .settings-section-heading[data-section="ai"] .settings-section-icon{border-color:#ccdcf3;background:#eff5ff;color:#4579c7}
      .settings-section-heading[data-section="updates"] .settings-section-icon{border-color:#cce8df;background:#ecfaf4;color:#2d9471}
      .settings-section-heading[data-section="health"] .settings-section-icon{border-color:#cbe9dc;background:#effaf4;color:#29825c}
      @media(max-width:980px){.settings-layout{grid-template-columns:225px minmax(0,1fr)}.settings-content{padding-right:28px;padding-left:28px}}
      @media(max-width:760px){.settings-header{min-height:58px}.settings-page-heading{align-items:flex-start}.settings-layout{grid-template-columns:1fr}.settings-sidebar{position:static;width:100%;height:auto;max-height:none;padding:9px;border-right:0;border-bottom:1px solid #dfe9df;overflow:visible}.settings-sidebar-label{padding:5px 8px 9px}.settings-nav{display:flex;overflow-x:auto;padding-bottom:3px}.settings-nav a{min-width:max-content;min-height:38px}.settings-content{min-width:0;padding:18px 13px 30px}.settings-card{padding:16px}.settings-section-heading h2{font-size:19px}.settings-profile-grid{grid-template-columns:1fr}.settings-profile-logo{display:grid;grid-template-columns:140px minmax(0,1fr);align-items:center;gap:14px}.settings-profile-logo .settings-logo-preview{height:110px;margin:0}}
      @media(max-width:760px){.settings-user-workspace-grid .settings-profile-grid{grid-template-columns:1fr}.settings-user-workspace-grid .settings-profile-fields{grid-template-columns:1fr}}
      @media(max-width:520px){.settings-grid,.settings-checks,.settings-profile-fields,.settings-contact-fields{grid-template-columns:1fr}.settings-profile-fields>.settings-field:last-child{grid-column:auto}.settings-contact-options{display:grid;grid-template-columns:1fr}.settings-health-item{grid-template-columns:1fr auto}.settings-health-item span{grid-column:1/-1;grid-row:2}.settings-actions{justify-content:stretch}.settings-actions .settings-btn{flex:1}.settings-header{gap:10px;padding:9px 12px}.settings-header strong{font-size:14px}.settings-header button{padding:7px 9px}.settings-profile-logo{grid-template-columns:1fr}.settings-profile-logo .settings-logo-preview{height:140px}}
      @media(prefers-reduced-motion:reduce){.settings-user-form-panel,.settings-user-form-backdrop{transition:none}}
    @endif
  </style>
</head>
<body class="{{ $page === 'settings' ? 'settings-page' : '' }} {{ $showClientUserForm ? 'user-drawer-open' : '' }}">
@if ($page === 'settings')
  <header class="settings-header">
    <a href="{{ route('client.portal.dashboard', ['slug' => $client->slug]) }}">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M9 12h12"/><path d="M3 4v16"/></svg>
      Dashboard
    </a>
    <strong>Settings</strong>
    <details class="settings-profile-menu">
      <summary class="settings-profile-trigger">
        @if ($portalProfile['avatar_url'])
          <img src="{{ $portalProfile['avatar_url'] }}" alt="">
        @else
          <span class="settings-profile-avatar">{{ mb_strtoupper(mb_substr($portalProfile['name'], 0, 1)) }}</span>
        @endif
        <strong>{{ $portalProfile['name'] }}</strong>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
      </summary>
      <div class="settings-profile-dropdown">
        <a href="{{ route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security', 'profile' => 1]) }}">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
          My Profile
        </a>
        <form method="POST" action="{{ route('client.portal.logout', ['slug' => $client->slug]) }}">@csrf<button type="submit">Log out</button></form>
      </div>
    </details>
  </header>
@else
  <header>
    <a href="{{ route('client.portal.dashboard', ['slug' => $client->slug]) }}">ڈیش بورڈ</a>
    <strong>{{ $client->name }}</strong>
    <a class="portal-profile-link" href="{{ route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security', 'profile' => 1]) }}">
      @if ($portalProfile['avatar_url'])
        <img src="{{ $portalProfile['avatar_url'] }}" alt="">
      @else
        <span>{{ mb_strtoupper(mb_substr($portalProfile['name'], 0, 1)) }}</span>
      @endif
      {{ $portalProfile['name'] }}
    </a>
    <form method="POST" action="{{ route('client.portal.logout', ['slug' => $client->slug]) }}">@csrf<button type="submit">لاگ آؤٹ</button></form>
  </header>
@endif
<main class="{{ $page === 'settings' ? 'settings-main' : '' }}">
  @if ($page !== 'settings')
    <h1>{{ $title }}</h1>
  @endif
  @if (str_starts_with($page, 'reports.') && $firmReportContacts->isNotEmpty())
    <div class="firm-report-contacts" aria-label="Company contacts">
      @foreach ($firmReportContacts as $contact)
        <span>{{ $contact['name'] }}: {{ $contact['phone'] }}</span>
      @endforeach
    </div>
  @endif
  @if ($page !== 'settings' && session('success'))
    <div class="notice">{{ session('success') }}</div>
  @endif
  @if ($page !== 'settings' && $errors->any())
    <div class="errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
  @endif

  @if ($page === 'accounts.create')
    <section class="card">
      <form method="POST" action="{{ route($postRoute, ['slug' => $client->slug]) }}">@csrf
        <div class="grid">
          <label>اکاؤنٹ کوڈ<input name="code" value="{{ old('code') }}" required maxlength="20"></label>
          <label>اکاؤنٹ کی قسم<select name="account_type_id" required><option value="">منتخب کریں</option>@foreach ($accountTypes as $type)<option value="{{ $type->id }}" @selected(old('account_type_id') == $type->id)>{{ $type->name_ur }} ({{ $type->name_en }})</option>@endforeach</select></label>
          <label>نام (اردو)<input name="name_ur" value="{{ old('name_ur') }}" required></label>
          <label>نام (English)<input name="name_en" value="{{ old('name_en') }}"></label>
          <label>فون<input name="phone" value="{{ old('phone') }}"></label>
          <label>شہر<input name="city" value="{{ old('city') }}"></label>
          <label>پتہ<input name="address" value="{{ old('address') }}"></label>
          <label>کمیشن فیصد<input type="number" name="commission_pct" min="0" max="100" step="0.01" value="{{ old('commission_pct', 0) }}"></label>
          <label>لگانہ<input type="number" name="default_lagana" min="0" step="0.01" value="{{ old('default_lagana', 0) }}"></label>
          <label>ریکوری گروپ<select name="recovery_group_id"><option value="">کوئی نہیں</option>@foreach ($recoveryGroups as $group)<option value="{{ $group->id }}">{{ $group->name_ur }}</option>@endforeach</select></label>
        </div><div class="actions"><button type="submit">کھاتہ محفوظ کریں</button><a class="button" href="{{ route('client.portal.accounts.index', ['slug' => $client->slug]) }}">تمام کھاتے</a></div>
      </form>
    </section>
  @elseif ($page === 'items.create')
    <section class="card">
      <form method="POST" action="{{ route($postRoute, ['slug' => $client->slug]) }}">@csrf
        <div class="grid">
          <label>جنس کا نام (اردو)<input name="name_ur" value="{{ old('name_ur') }}" required></label>
          <label>نام (English)<input name="name_en" value="{{ old('name_en') }}"></label>
          <label>کمیشن فیصد<input type="number" name="default_commission_pct" min="0" max="100" step="0.01" value="{{ old('default_commission_pct', 0) }}"></label>
          <label>مزدوری ریٹ<input type="number" name="default_mazdoori_rate" min="0" step="0.01" value="{{ old('default_mazdoori_rate', 0) }}"></label>
          <label>مارکیٹ فیس ریٹ<input type="number" name="default_market_fee_rate" min="0" step="0.01" value="{{ old('default_market_fee_rate', 0) }}"></label>
          <label>منشیانہ ریٹ<input type="number" name="default_munshiana_rate" min="0" step="0.01" value="{{ old('default_munshiana_rate', 0) }}"></label>
          <label>لگانہ<input type="number" name="default_lagana" min="0" step="0.01" value="{{ old('default_lagana', 10) }}"></label>
        </div><div class="actions"><button type="submit">جنس محفوظ کریں</button></div>
      </form>
    </section>
  @elseif (str_starts_with($page, 'vouchers.'))
    <section class="card">
      <form method="POST" action="{{ route($postRoute, ['slug' => $client->slug]) }}">@csrf
        <div class="grid">
          <label>تاریخ<input type="date" name="voucher_date" value="{{ old('voucher_date', now()->toDateString()) }}" required></label>
          @if ($page === 'vouchers.jv')
            <label>ڈیبٹ اکاؤنٹ<select name="debit_account_id" required><option value="">منتخب کریں</option>@foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->name_ur }} ({{ $account->code }})</option>@endforeach</select></label>
            <label>کریڈٹ اکاؤنٹ<select name="credit_account_id" required><option value="">منتخب کریں</option>@foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->name_ur }} ({{ $account->code }})</option>@endforeach</select></label>
          @else
            <label>اکاؤنٹ<select name="account_id" required><option value="">منتخب کریں</option>@foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->name_ur }} ({{ $account->code }})</option>@endforeach</select></label>
            @if ($page === 'vouchers.agrai')
              <label>ریکوری گروپ<select name="recovery_group_id" required><option value="">منتخب کریں</option>@foreach ($recoveryGroups as $group)<option value="{{ $group->id }}">{{ $group->name_ur }}</option>@endforeach</select></label>
            @endif
          @endif
          <label>رقم<input type="number" name="amount" min="0.01" step="0.01" value="{{ old('amount') }}" required></label>
          <label>تفصیل<input name="narration" value="{{ old('narration') }}"></label>
        </div><div class="actions"><button type="submit">واؤچر پوسٹ کریں</button></div>
      </form>
    </section>
  @elseif ($page === 'settings')
    @php
      $settingsNavigation = [
        'profile' => 'Company Profile',
        'regional' => 'Regional',
        'accounting' => 'Accounting Roles',
        'bill_design' => 'Bill Design',
        'users_security' => 'Users & Security',
        'printing' => 'Printing',
        'backup' => 'Backup & Restore',
        'notifications' => 'Notifications',
        'ai' => 'AI Agent',
        'updates' => 'Updates',
        'health' => 'Health Check',
      ];
      $settingsDescriptions = [
        'profile' => 'Manage the firm identity and contact details used by the workspace.',
        'regional' => 'Save the time zone, date and number formats, and the default language.',
        'accounting' => 'Map every accounting role to the correct ledger account.',
        'bill_design' => 'A workspace for future bill layout and print design controls.',
        'users_security' => 'Manage workspace users and the firm security policy.',
        'printing' => 'Configure bill layouts, print language, logos, and footer text.',
        'backup' => 'Choose backup preferences and review the latest backup result.',
        'notifications' => 'Choose which operational events should trigger notifications.',
        'ai' => 'Configure a provider, privacy safeguards, access roles, and usage limits.',
        'updates' => 'Choose the update channel and the approval workflow.',
        'health' => 'Review the configuration checks that protect daily operations.',
      ];
      $settingsValues = $settingsGroups[$settingsSection] ?? [];
      $profileContacts = old('settings.contacts');
      if (! is_array($profileContacts)) {
        $profileContacts = $settingsValues['contacts'] ?? null;
      }
      if (! is_array($profileContacts)) {
        $profileContacts = collect(['phone_2', 'phone_3'])
          ->map(fn (string $key): ?array => filled($settings[$key] ?? null) ? [
            'name' => '',
            'phone' => $settings[$key],
            'show_on_bills' => true,
            'show_on_reports' => false,
          ] : null)
          ->filter()
          ->values()
          ->all();
      }
      $profileContacts = array_pad(array_values($profileContacts), 3, []);
      $accountingRoleLabels = [
        'cash' => 'Cash account',
        'difference' => 'Difference account',
        'lagana' => 'Lagana account',
        'sale_purchase' => 'Sales / purchase account',
        'profit_loss' => 'Profit / loss account',
        'cash_bill_payment' => 'Cash bill payment account',
        'commission' => 'Commission income account',
        'store_rent' => 'Store rent account',
        'mazdoori' => 'Mazdoori account',
        'market' => 'Market fee account',
        'munshiana' => 'Munshiana account',
        'kharch' => 'Kharch account',
        'karaya' => 'Karaya account',
        'local_karaya' => 'Local karaya account',
        'zakat' => 'Zakat account',
      ];
    @endphp
    <div class="settings-layout{{ $canManageSettings ? '' : ' settings-layout-profile-only' }}">
      @if ($canManageSettings)
      <aside class="settings-sidebar" aria-label="Settings sections">
        <div class="settings-sidebar-label">Workspace settings</div>
        <nav class="settings-nav">
          @foreach ($settingsNavigation as $sectionKey => $sectionLabel)
            <a href="{{ route('client.portal.settings', ['slug' => $client->slug, 'section' => $sectionKey]) }}" class="{{ $settingsSection === $sectionKey ? 'active' : '' }}" @if ($settingsSection === $sectionKey) aria-current="page" @endif>
              <span class="settings-nav-icon" aria-hidden="true">
                @switch($sectionKey)
                  @case('profile')
                    <svg viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M5 21V5l7-3 7 3v16"/><path d="M9 9h.01M15 9h.01M9 13h.01M15 13h.01M10 21v-4h4v4"/></svg>
                    @break
                  @case('regional')
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/></svg>
                    @break
                  @case('accounting')
                    <svg viewBox="0 0 24 24"><path d="M5 4h14v16H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z"/><path d="M7 8h10M7 12h10M7 16h6"/></svg>
                    @break
                  @case('bill_design')
                    <svg viewBox="0 0 24 24"><path d="M5 3h14v18l-3-2-4 2-4-2-3 2z"/><path d="M9 8h6M9 12h6M9 16h3"/></svg>
                    @break
                  @case('users_security')
                    <svg viewBox="0 0 24 24"><circle cx="8" cy="7" r="3.5"/><path d="M2.5 20v-1.5a5.5 5.5 0 0 1 11 0V20M17 11l4 1.5v3.2c0 2.3-1.5 4-4 5.3-2.5-1.3-4-3-4-5.3v-3.2L17 11Z"/></svg>
                    @break
                  @case('printing')
                    <svg viewBox="0 0 24 24"><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v7H6z"/></svg>
                    @break
                  @case('backup')
                    <svg viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3 1.1 0 2.2-.1 3.2-.3M4 11v6c0 1.7 3.6 3 8 3 1.4 0 2.7-.2 3.8-.5"/><path d="m16 16 2-2 2 2m-2-2v6"/></svg>
                    @break
                  @case('notifications')
                    <svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
                    @break
                  @case('ai')
                    <svg viewBox="0 0 24 24"><rect x="7" y="7" width="10" height="10" rx="2"/><path d="M9 10h6m-6 4h4M9 3v4m6-4v4M9 17v4m6-4v4M3 9h4m-4 6h4m10-6h4m-4 6h4"/></svg>
                    @break
                  @case('updates')
                    <svg viewBox="0 0 24 24"><path d="M20 7v5h-5"/><path d="M4 17v-5h5"/><path d="M5.5 9a7 7 0 0 1 11.6-2L20 12M4 12l2.9 5a7 7 0 0 0 11.6-2"/></svg>
                    @break
                  @default
                    <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg>
                @endswitch
              </span>
              {{ $sectionLabel }}
            </a>
          @endforeach
        </nav>
      </aside>
      @endif
      <section class="settings-content">
        @if (session('success'))
          <div class="notice">{{ session('success') }}</div>
        @endif
        @if ($errors->any() && ! filled(old('user_form_mode')))
          <div class="errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <div class="settings-section-heading" data-section="{{ $settingsSection }}">
          <div>
            <h2>
              <span class="settings-section-icon" aria-hidden="true">
                @switch($settingsSection)
                  @case('profile')<svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V5l7-3 7 3v16M9 9h.01M15 9h.01M9 13h.01M15 13h.01M10 21v-4h4v4"/></svg>@break
                  @case('regional')<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/></svg>@break
                  @case('accounting')<svg viewBox="0 0 24 24"><path d="M5 4h14v16H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z"/><path d="M7 8h10M7 12h10M7 16h6"/></svg>@break
                  @case('bill_design')<svg viewBox="0 0 24 24"><path d="M5 3h14v18l-3-2-4 2-4-2-3 2z"/><path d="M9 8h6M9 12h6M9 16h3"/></svg>@break
                  @case('users_security')<svg viewBox="0 0 24 24"><circle cx="8" cy="7" r="3.5"/><path d="M2.5 20v-1.5a5.5 5.5 0 0 1 11 0V20M17 11l4 1.5v3.2c0 2.3-1.5 4-4 5.3-2.5-1.3-4-3-4-5.3v-3.2L17 11Z"/></svg>@break
                  @case('printing')<svg viewBox="0 0 24 24"><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z"/></svg>@break
                  @case('backup')<svg viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3 1.1 0 2.2-.1 3.2-.3M4 11v6c0 1.7 3.6 3 8 3 1.4 0 2.7-.2 3.8-.5"/><path d="m16 16 2-2 2 2m-2-2v6"/></svg>@break
                  @case('notifications')<svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>@break
                  @case('ai')<svg viewBox="0 0 24 24"><rect x="7" y="7" width="10" height="10" rx="2"/><path d="M9 10h6m-6 4h4M9 3v4m6-4v4M9 17v4m6-4v4M3 9h4m-4 6h4m10-6h4m-4 6h4"/></svg>@break
                  @case('updates')<svg viewBox="0 0 24 24"><path d="M20 7v5h-5M4 17v-5h5M5.5 9a7 7 0 0 1 11.6-2L20 12M4 12l2.9 5a7 7 0 0 0 11.6-2"/></svg>@break
                  @default<svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg>
                @endswitch
              </span>
              {{ $isOwnProfilePage ? 'My Profile' : $settingsNavigation[$settingsSection] }}
            </h2>
            <p>{{ $isOwnProfilePage ? (in_array($clientPortalRole, ['owner', 'admin'], true) ? 'Update your display name, profile picture, and password.' : 'Update your display name and profile picture.') : $settingsDescriptions[$settingsSection] }}</p>
          </div>
        </div>

        @if ($settingsSection === 'profile')
          <form method="POST" action="{{ route('client.portal.settings.update', ['slug' => $client->slug]) }}" enctype="multipart/form-data">
            @csrf<input type="hidden" name="section" value="profile">
            <section class="settings-card">
              <h3>Company Information</h3>
              <p>Manage the firm identity and contact details saved for this tenant. Add at least one company name.</p>
              <div class="settings-profile-grid">
                <div class="settings-profile-logo">
                  <div class="settings-inline">
                    <div class="settings-logo-preview" id="company-logo-preview">
                      @if ($logoUrl)<img src="{{ $logoUrl }}" alt="Current company logo">@else<span>No logo</span>@endif
                    </div>
                  </div>
                  <label class="settings-field"><span>Company Logo</span><input type="file" name="logo" data-preview-target="company-logo-preview" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><small class="settings-help">JPG, PNG, or WebP; maximum 2 MB.</small></label>
                </div>
                <div class="settings-profile-fields">
                  <label class="settings-field"><span>Company Name (Urdu)</span><input name="settings[firm_name_ur]" value="{{ old('settings.firm_name_ur', $settingsValues['firm_name_ur'] ?? $settings['firm_name'] ?? $client->name) }}" dir="rtl"></label>
                  <label class="settings-field"><span>Company Name (English)</span><input name="settings[firm_name_en]" value="{{ old('settings.firm_name_en', $settingsValues['firm_name_en'] ?? $settings['firm_name_en'] ?? '') }}"></label>
                  <label class="settings-field"><span>Proprietor Name</span><input name="settings[proprietor_name]" value="{{ old('settings.proprietor_name', $settingsValues['proprietor_name'] ?? $settings['proprietor_name'] ?? $client->proprietor_name ?? '') }}"></label>
                  <label class="settings-field"><span>Primary Phone</span><input name="settings[phone]" type="tel" value="{{ old('settings.phone', $settingsValues['phone'] ?? $settings['phone'] ?? $client->phone) }}"></label>
                  <label class="settings-field"><span>Company Address</span><textarea name="settings[address]" rows="3">{{ old('settings.address', $settingsValues['address'] ?? $settings['address'] ?? $client->address) }}</textarea></label>
                </div>
              </div>
            </section>
            <section class="settings-card">
              <h3>Contact Persons</h3>
              <p>Add up to three named contacts. Choose whether each one appears on bills, reports, or both.</p>
              <div class="settings-contact-list">
                @foreach (range(0, 2) as $contactIndex)
                  @php $contact = $profileContacts[$contactIndex] ?? []; @endphp
                  <div class="settings-contact-card">
                    <h4 class="settings-contact-title">Contact Person {{ $contactIndex + 1 }}</h4>
                    <div class="settings-contact-fields">
                      <label class="settings-field"><span>Contact Name</span><input name="settings[contacts][{{ $contactIndex }}][name]" value="{{ old('settings.contacts.'.$contactIndex.'.name', $contact['name'] ?? '') }}" maxlength="100"></label>
                      <label class="settings-field"><span>Phone Number</span><input name="settings[contacts][{{ $contactIndex }}][phone]" type="tel" value="{{ old('settings.contacts.'.$contactIndex.'.phone', $contact['phone'] ?? '') }}" maxlength="30"></label>
                    </div>
                    <div class="settings-contact-options">
                      <label class="settings-check"><input type="hidden" name="settings[contacts][{{ $contactIndex }}][show_on_bills]" value="0"><input type="checkbox" name="settings[contacts][{{ $contactIndex }}][show_on_bills]" value="1" @checked((bool) old('settings.contacts.'.$contactIndex.'.show_on_bills', $contact['show_on_bills'] ?? false))>Show on bills</label>
                      <label class="settings-check"><input type="hidden" name="settings[contacts][{{ $contactIndex }}][show_on_reports]" value="0"><input type="checkbox" name="settings[contacts][{{ $contactIndex }}][show_on_reports]" value="1" @checked((bool) old('settings.contacts.'.$contactIndex.'.show_on_reports', $contact['show_on_reports'] ?? false))>Show on reports</label>
                    </div>
                  </div>
                @endforeach
              </div>
              <div class="settings-actions"><button class="settings-btn settings-btn-primary" type="submit">Save Company Profile</button></div>
            </section>
          </form>
        @elseif ($settingsSection === 'regional')
          <form method="POST" action="{{ route('client.portal.settings.update', ['slug' => $client->slug]) }}">
            @csrf<input type="hidden" name="section" value="regional">
            <section class="settings-card">
              <h3>Regional Preferences</h3><p>Choose the defaults used for dates, amounts, and language in this firm.</p>
              <div class="settings-grid">
                <label class="settings-field"><span>Time Zone</span>
                  @if ($settingsLocked)<input type="hidden" name="settings[timezone]" value="{{ old('settings.timezone', $settingsValues['timezone'] ?? 'Asia/Karachi') }}">@endif
                  <select name="settings[timezone]" @disabled($settingsLocked)>
                  @foreach (['Asia/Karachi' => 'Pakistan (Asia/Karachi)', 'UTC' => 'UTC', 'Asia/Dubai' => 'Dubai (Asia/Dubai)'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('settings.timezone', $settingsValues['timezone'] ?? 'Asia/Karachi') === $value)>{{ $label }}</option>
                  @endforeach
                </select>@if ($settingsLocked)<small class="settings-help">Locked after the first posting.</small>@endif</label>
                <label class="settings-field"><span>Date Format</span><select name="settings[date_format]">
                  @foreach (['d-m-Y' => 'DD-MM-YYYY', 'Y-m-d' => 'YYYY-MM-DD', 'm/d/Y' => 'MM/DD/YYYY'] as $value => $label)<option value="{{ $value }}" @selected(old('settings.date_format', $settingsValues['date_format'] ?? 'd-m-Y') === $value)>{{ $label }}</option>@endforeach
                </select></label>
                <label class="settings-field"><span>Number Format</span><select name="settings[number_format]">
                  <option value="western" @selected(old('settings.number_format', $settingsValues['number_format'] ?? 'western') === 'western')>Western (1,234,567.89)</option>
                  <option value="indian" @selected(old('settings.number_format', $settingsValues['number_format'] ?? 'western') === 'indian')>Indian (12,34,567.89)</option>
                </select></label>
                <label class="settings-field"><span>Default Language</span><select name="settings[language]">
                  <option value="en" @selected(old('settings.language', $settingsValues['language'] ?? 'en') === 'en')>English</option>
                  <option value="ur" @selected(old('settings.language', $settingsValues['language'] ?? 'en') === 'ur')>Urdu</option>
                </select></label>
              </div>
              <div class="settings-actions"><button class="settings-btn settings-btn-primary" type="submit">Save Regional Settings</button></div>
            </section>
          </form>
        @elseif ($settingsSection === 'accounting')
          <form method="POST" action="{{ route('client.portal.settings.update', ['slug' => $client->slug]) }}">
            @csrf<input type="hidden" name="section" value="accounting">
            @if ($settingsLocked)<div class="settings-lock-note"><strong>Locked:</strong> Accounting role mappings cannot be changed after the first posting.</div>@endif
            <section class="settings-card">
              <h3>Required Ledger Account Roles</h3><p>Map each role to the account that should receive its ledger entries.</p>
              <div class="settings-grid">
                @foreach ($accountingRoleKeys as $roleKey)
                  <label class="settings-field"><span>{{ $accountingRoleLabels[$roleKey] }}</span>
                    @if ($settingsLocked)<input type="hidden" name="settings[roles][{{ $roleKey }}]" value="{{ old('settings.roles.'.$roleKey, $accountRoles[$roleKey] ?? '') }}">@endif
                    <select name="settings[roles][{{ $roleKey }}]" @disabled($settingsLocked)>
                      <option value="">Not assigned</option>
                      @foreach ($settingsAccounts as $account)
                        <option value="{{ $account->id }}" @selected((string) old('settings.roles.'.$roleKey, $accountRoles[$roleKey] ?? '') === (string) $account->id)>{{ $account->name_en ?: 'Account '.$account->code }} ({{ $account->code }})</option>
                      @endforeach
                    </select>
                  </label>
                @endforeach
              </div>
              <div class="settings-actions"><button class="settings-btn settings-btn-primary" type="submit" @disabled($settingsLocked)>Save Accounting Roles</button></div>
            </section>
          </form>
        @elseif ($settingsSection === 'bill_design')
          <section class="settings-card">
            <h3>Bill Design</h3>
            <p>Customize the appearance and layout of your printed bills.</p>
            <div class="settings-info-note"><strong>Coming soon:</strong> Bill design controls will be added here in a future update.</div>
          </section>
        @elseif ($settingsSection === 'users_security')
          @php
            $canManageClientUsers = in_array($clientPortalRole, ['owner', 'admin'], true);
            $initialUserFormMode = old('user_form_mode', '');
            $initialUserFormTargetId = old('user_form_target_id', '');
          @endphp
          @if ($isOwnProfilePage)
            <section class="settings-card">
              <h3>Personal Profile</h3>
              <p>Update your display name and profile picture.@if (in_array($clientPortalRole, ['owner', 'admin'], true)) You can also change your password here.@endif</p>
              <form method="POST" action="{{ route('client.portal.profile.update', ['slug' => $client->slug]) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="settings-profile-grid">
                  <div class="settings-profile-logo">
                    <div class="settings-avatar-preview" id="own-profile-avatar-preview">
                      @if ($portalProfile['avatar_url'])
                        <img src="{{ $portalProfile['avatar_url'] }}" alt="Current profile picture">
                      @else
                        {{ mb_strtoupper(mb_substr($portalProfile['name'], 0, 1)) }}
                      @endif
                    </div>
                    <label class="settings-field"><span>Profile Picture</span><input type="file" name="avatar" data-preview-target="own-profile-avatar-preview" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" @disabled(! $clientUserManagementReady && $clientPortalUserId !== null)><small class="settings-help">JPG, PNG, or WebP; maximum 2 MB.</small></label>
                  </div>
                  <div class="settings-profile-fields">
                    <label class="settings-field"><span>Full Name</span><input name="name" required maxlength="255" value="{{ old('name', $portalProfile['name']) }}"></label>
                    @if (in_array($clientPortalRole, ['owner', 'admin'], true))
                      <label class="settings-field"><span>Email</span><input value="{{ $portalProfile['email'] }}" readonly></label>
                      <label class="settings-field"><span>Role</span><input value="{{ $portalProfile['role'] }}" readonly></label>
                      <label class="settings-field settings-password-field"><span>New Password (optional)</span><input name="password" type="password" autocomplete="new-password" minlength="{{ $settingsValues['password_min_length'] ?? 12 }}"><button class="settings-password-toggle" type="button" data-password-toggle aria-label="Show password" title="Show password"><svg data-password-eye-open viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg data-password-eye-closed viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9"/><path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/></svg></button><small class="settings-help">Leave blank to keep your current password.</small></label>
                      <label class="settings-field settings-password-field"><span>Confirm New Password</span><input name="password_confirmation" type="password" autocomplete="new-password"><button class="settings-password-toggle" type="button" data-password-toggle aria-label="Show password" title="Show password"><svg data-password-eye-open viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg data-password-eye-closed viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9"/><path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/></svg></button></label>
                    @endif
                  </div>
                </div>
                @if (! $clientUserManagementReady && $clientPortalUserId !== null)
                  <div class="settings-info-note" style="margin-top:16px"><strong>Upgrade required:</strong> You can update your name now. Run <code>php run_migration_0025.php</code> to enable profile picture uploads.</div>
                @endif
                <div class="settings-actions">
                  @if ($canManageSettings)
                    <a class="settings-btn" href="{{ route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']) }}">Back to Users</a>
                  @endif
                  <button class="settings-btn settings-btn-primary" type="submit">Save Profile</button>
                </div>
              </form>
            </section>
          @else
          <section class="settings-user-summary" aria-label="Workspace user summary">
            <article class="settings-user-summary-card" aria-label="Active Users: {{ $clientUserCounts['active'] }}">
              <span class="settings-user-summary-label">Active Users</span>
              <strong class="settings-user-summary-count">{{ $clientUserCounts['active'] }}</strong>
            </article>
            <article class="settings-user-summary-card inactive" aria-label="Deactivated Users: {{ $clientUserCounts['deactivated'] }}">
              <span class="settings-user-summary-label">Deactivated Users</span>
              <strong class="settings-user-summary-count">{{ $clientUserCounts['deactivated'] }}</strong>
            </article>
            <article class="settings-user-summary-card admin" aria-label="Admin Users: {{ $clientUserCounts['admins'] }}">
              <span class="settings-user-summary-label">Admin Users</span>
              <strong class="settings-user-summary-count">{{ $clientUserCounts['admins'] }}</strong>
            </article>
          </section>
          @if (! $clientUserManagementReady)
            <div class="settings-info-note"><strong>Upgrade required:</strong> Existing users are shown below. Run <code>php run_migration_0025.php</code> to enable user creation, profile pictures, and username sign-in.</div>
          @endif
          <section class="settings-card">
            <div class="settings-user-section-heading">
              <h3>Workspace Users</h3>
              @if ($canManageClientUsers && $clientUserManagementReady)
                <button class="settings-btn settings-btn-primary" type="button" data-user-form-open="create">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                  Create User
                </button>
              @endif
            </div>
            <div class="settings-user-workspace-grid">
            @if ($clientUserManagementReady)
              <button class="settings-user-form-backdrop" type="button" aria-label="Close user form" aria-hidden="true" tabindex="-1"></button>
              <aside
                class="settings-user-form-panel"
                aria-label="Workspace user form"
                aria-hidden="true"
                tabindex="-1"
                data-store-url="{{ route('client.portal.users.store', ['slug' => $client->slug]) }}"
                data-profile-url="{{ route('client.portal.profile.update', ['slug' => $client->slug]) }}"
                data-can-change-own-password="{{ $canManageClientUsers ? 'true' : 'false' }}"
                data-initial-mode="{{ $initialUserFormMode }}"
                data-initial-user-id="{{ $initialUserFormTargetId }}"
              >
                <div class="settings-user-form-title">
                  <h4 data-user-form-title>{{ $canManageClientUsers ? 'Create Workspace User' : 'Edit My Profile' }}</h4>
                  <button class="settings-user-form-close" type="button" aria-label="Close user form">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                  </button>
                </div>
                <p data-user-form-description>{{ $canManageClientUsers ? 'Only Owner and Admin can create or edit workspace user accounts.' : 'Update only your display name and profile picture.' }}</p>
                <form method="POST" action="{{ route('client.portal.users.store', ['slug' => $client->slug]) }}" enctype="multipart/form-data" data-user-form>
                  @csrf
                  <input type="hidden" name="_method" value="PUT" disabled data-user-form-method>
                  <input type="hidden" name="user_form_mode" value="{{ old('user_form_mode', '') }}" data-user-form-mode>
                  <input type="hidden" name="user_form_target_id" value="{{ old('user_form_target_id', '') }}" data-user-form-target>
                  @if ($errors->any() && filled(old('user_form_mode')))
                    <div class="settings-form-errors" role="alert">
                      <strong>Please fix the following:</strong>
                      <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                  @endif
                  <div class="settings-profile-grid">
                    <label class="settings-field">
                      <span>Profile Picture</span>
                      <span class="settings-avatar-preview" id="client-user-avatar-preview">
                        U
                      </span>
                      <input type="file" name="avatar" data-preview-target="client-user-avatar-preview" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                      <small class="settings-help">JPG, PNG, or WebP; maximum 2 MB.</small>
                    </label>
                    <div class="settings-profile-fields">
                      <label class="settings-field"><span>Full Name</span><input name="name" required maxlength="255" value="{{ old('name', '') }}"></label>
                      @if ($canManageClientUsers)
                        <label class="settings-field" data-user-admin-field><span>Email</span><input name="email" type="email" required maxlength="255" value="{{ old('email', '') }}"></label>
                        <label class="settings-field" data-user-admin-field><span>Username</span><input name="username" required maxlength="100" value="{{ old('username', '') }}"></label>
                        <label class="settings-field" data-user-admin-field><span>Role</span><select name="role" required>@foreach ($clientUserRoles as $roleValue => $roleLabel)@if ($roleValue !== 'owner' || $clientPortalRole === 'owner')<option value="{{ $roleValue }}" @selected(old('role', 'data_entry_operator') === $roleValue)>{{ $roleLabel }}</option>@endif @endforeach</select></label>
                        <label class="settings-field settings-password-field" data-user-password-field><span data-user-password-label>Password</span><input name="password" type="password" autocomplete="new-password" minlength="{{ $settingsValues['password_min_length'] ?? 12 }}" required><button class="settings-password-toggle" type="button" data-password-toggle aria-label="Show password" title="Show password"><svg data-password-eye-open viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg data-password-eye-closed viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9"/><path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/></svg></button><small class="settings-help">Leave blank to keep the current password when editing.</small></label>
                        <label class="settings-field settings-password-field" data-user-password-field><span>Confirm Password</span><input name="password_confirmation" type="password" autocomplete="new-password" required><button class="settings-password-toggle" type="button" data-password-toggle aria-label="Show password" title="Show password"><svg data-password-eye-open viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg data-password-eye-closed viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9"/><path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/></svg></button></label>
                      @endif
                    </div>
                  </div>
                  <div class="settings-actions">
                    <button class="settings-btn" type="button" data-user-form-cancel>Cancel</button>
                    <button class="settings-btn settings-btn-primary" type="submit" data-user-form-submit>{{ $canManageClientUsers ? 'Create User' : 'Save Profile' }}</button>
                  </div>
                </form>
              </aside>
            @else
              <p>User creation is unavailable until the tenant user-management migration is applied.</p>
            @endif
            <div class="settings-user-table">
              <div class="settings-table-wrap">
              <table class="settings-table">
                <thead><tr><th>User</th><th>Username</th><th>Role</th><th>Status</th><th>Last Login</th>@if ($clientUserManagementReady)<th>Actions</th>@endif</tr></thead>
                <tbody>
                  @forelse ($clientUsers as $clientUser)
                    @php
                      $isOwnClientUser = ($clientPortalUserId !== null && (int) $clientPortalUserId === (int) ($clientUser->id ?? 0))
                        || ($clientPortalUserId === null && ($clientUser->is_legacy_owner ?? false));
                      $canManageThisClientUser = $canManageClientUsers
                        && ! ($clientUser->is_legacy_owner ?? false)
                        && ($clientUser->role !== 'owner' || $clientPortalRole === 'owner')
                        && ! $isOwnClientUser;
                      $clientUserRoleClass = match ($clientUser->role) {
                        'owner' => 'owner',
                        'admin' => 'admin',
                        'manager' => 'manager',
                        'staff' => 'staff',
                        'data_entry_operator', 'deo' => 'data-entry-operator',
                        default => 'staff',
                      };
                    @endphp
                    <tr>
                      <td><div class="settings-user-row"><span class="settings-user-avatar">@if ($clientUser->avatar_url)<img src="{{ $clientUser->avatar_url }}" alt="">@else{{ mb_strtoupper(mb_substr($clientUser->name, 0, 1)) }}@endif</span><span class="settings-user-name"><strong>{{ $clientUser->name }}@if ($isOwnClientUser) <small class="settings-badge">You</small>@endif</strong><small>{{ $clientUser->email }}</small></span></div></td>
                      <td>{{ $clientUser->username }}</td>
                      <td><span class="settings-role-badge role-{{ $clientUserRoleClass }}">{{ in_array($clientUser->role, ['data_entry_operator', 'deo'], true) ? 'DEO' : ($clientUserRoles[$clientUser->role] ?? 'Staff') }}</span></td>
                      <td><span class="settings-badge {{ $clientUser->is_active ? '' : 'warning' }}"><span class="settings-status"></span>{{ $clientUser->is_active ? 'Active' : 'Inactive' }}</span></td>
                      <td>{{ $clientUser->last_login_at ?: 'Never' }}</td>
                      @if ($clientUserManagementReady)
                        <td>
                          @if ($isOwnClientUser || $canManageThisClientUser)
                            <div class="settings-user-actions">
                              <details class="settings-user-row-menu" id="user-actions-{{ $clientUser->id ?? 'owner' }}">
                                <summary class="settings-user-menu-trigger" aria-label="Actions for {{ $clientUser->name }}">
                                  <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>
                                </summary>
                                <div class="settings-user-menu" data-row-user-menu>
                                  <button
                                    type="button"
                                    data-edit-user
                                    data-row-menu-id="user-actions-{{ $clientUser->id ?? 'owner' }}"
                                    data-user-mode="{{ $isOwnClientUser ? 'self' : 'edit' }}"
                                    data-user-id="{{ $clientUser->id }}"
                                    data-user-name="{{ $clientUser->name }}"
                                    data-user-email="{{ $clientUser->email }}"
                                    data-user-username="{{ $clientUser->username }}"
                                    data-user-role="{{ $clientUser->role }}"
                                    data-user-avatar="{{ $clientUser->avatar_url }}"
                                    data-user-update-url="{{ $clientUser->id ? route('client.portal.users.update', ['slug' => $client->slug, 'user' => $clientUser->id]) : '' }}"
                                  >{{ $isOwnClientUser ? 'Edit My Profile' : 'Edit User' }}</button>
                                  @if ($canManageThisClientUser)
                                    <form method="POST" action="{{ route('client.portal.users.status', ['slug' => $client->slug, 'user' => $clientUser->id]) }}">
                                      @csrf @method('PATCH')
                                      <input type="hidden" name="is_active" value="{{ $clientUser->is_active ? '0' : '1' }}">
                                      <button type="submit">{{ $clientUser->is_active ? 'Deactivate User' : 'Activate User' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('client.portal.users.destroy', ['slug' => $client->slug, 'user' => $clientUser->id]) }}" onsubmit="return confirm('Delete this user account?')">
                                      @csrf @method('DELETE')
                                      <button class="danger" type="submit">Delete User</button>
                                    </form>
                                  @endif
                                </div>
                              </details>
                            </div>
                          @endif
                        </td>
                      @endif
                    </tr>
                  @empty
                    <tr><td colspan="{{ $clientUserManagementReady ? 6 : 5 }}">No users have been created yet.</td></tr>
                  @endforelse
                </tbody>
              </table>
              </div>
            </div>
            </div>
          </section>
          <form method="POST" action="{{ route('client.portal.settings.update', ['slug' => $client->slug]) }}">
            @csrf<input type="hidden" name="section" value="users_security">
            <section class="settings-card">
              <h3>Password & Session Policy</h3><p>Define the minimum password and session security requirements.</p>
              <div class="settings-grid">
                <label class="settings-field"><span>Minimum Password Length</span><input type="number" name="settings[password_min_length]" min="8" max="128" value="{{ old('settings.password_min_length', $settingsValues['password_min_length'] ?? 12) }}"></label>
                <label class="settings-field"><span>Password Expiry (days; 0 = never)</span><input type="number" name="settings[password_expiry_days]" min="0" max="365" value="{{ old('settings.password_expiry_days', $settingsValues['password_expiry_days'] ?? 0) }}"></label>
                <label class="settings-field"><span>Session Timeout (minutes)</span><input type="number" name="settings[session_timeout_minutes]" min="5" max="1440" value="{{ old('settings.session_timeout_minutes', $settingsValues['session_timeout_minutes'] ?? 60) }}"></label>
                <label class="settings-field"><span>Failed Login Lockout Threshold</span><input type="number" name="settings[lockout_threshold]" min="3" max="20" value="{{ old('settings.lockout_threshold', $settingsValues['lockout_threshold'] ?? 5) }}"></label>
              </div>
              <div class="settings-checks" style="margin-top:16px">
                <label class="settings-check"><input type="hidden" name="settings[require_2fa_admin]" value="0"><input type="checkbox" name="settings[require_2fa_admin]" value="1" @checked((bool) old('settings.require_2fa_admin', $settingsValues['require_2fa_admin'] ?? true))>Require two-factor authentication for Admin</label>
              </div>
              <div class="settings-actions"><button class="settings-btn settings-btn-primary" type="submit">Save Security Settings</button></div>
            </section>
          </form>
          @endif
        @elseif ($settingsSection === 'printing')
          <form method="POST" action="{{ route('client.portal.settings.update', ['slug' => $client->slug]) }}">
            @csrf<input type="hidden" name="section" value="printing">
            <section class="settings-card">
              <h3>Print Templates</h3><p>Choose the default layouts and content used by printed bills.</p>
              <div class="settings-grid">
                <label class="settings-field"><span>A4 Template</span><select name="settings[a4_template]">@foreach (['standard' => 'Standard', 'compact' => 'Compact', 'detailed' => 'Detailed'] as $value => $label)<option value="{{ $value }}" @selected(old('settings.a4_template', $settingsValues['a4_template'] ?? 'standard') === $value)>{{ $label }}</option>@endforeach</select></label>
                <label class="settings-field"><span>Thermal Template</span><select name="settings[thermal_template]"><option value="58mm" @selected(old('settings.thermal_template', $settingsValues['thermal_template'] ?? '80mm') === '58mm')>58 mm</option><option value="80mm" @selected(old('settings.thermal_template', $settingsValues['thermal_template'] ?? '80mm') === '80mm')>80 mm</option></select></label>
                <label class="settings-field"><span>Print Language</span><select name="settings[language]"><option value="ur" @selected(old('settings.language', $settingsValues['language'] ?? 'ur') === 'ur')>Urdu</option><option value="en" @selected(old('settings.language', $settingsValues['language'] ?? 'ur') === 'en')>English</option><option value="bilingual" @selected(old('settings.language', $settingsValues['language'] ?? 'ur') === 'bilingual')>Bilingual</option></select></label>
                <label class="settings-field"><span>Custom Footer Text</span><textarea name="settings[custom_footer]" rows="3">{{ old('settings.custom_footer', $settingsValues['custom_footer'] ?? '') }}</textarea></label>
              </div>
              <div class="settings-info-note"><strong>Print note:</strong> Print preferences are saved here; the current bill print templates remain unchanged.</div>
              <div class="settings-checks" style="margin-top:16px">
                <label class="settings-check"><input type="hidden" name="settings[logo_enabled]" value="0"><input type="checkbox" name="settings[logo_enabled]" value="1" @checked((bool) old('settings.logo_enabled', $settingsValues['logo_enabled'] ?? true))>Show company logo on printouts</label>
                <label class="settings-check"><input type="hidden" name="settings[average_bill]" value="0"><input type="checkbox" name="settings[average_bill]" value="1" @checked((bool) old('settings.average_bill', $settingsValues['average_bill'] ?? false))>Show average bill option</label>
              </div>
              <div class="settings-actions"><button class="settings-btn settings-btn-primary" type="submit">Save Printing Settings</button></div>
            </section>
          </form>
        @elseif ($settingsSection === 'backup')
          <form method="POST" action="{{ route('client.portal.settings.update', ['slug' => $client->slug]) }}">
            @csrf<input type="hidden" name="section" value="backup">
            <section class="settings-card">
              <h3>Backup Preferences</h3><p>Set the backup schedule and retention preferences for this firm.</p>
              <div class="settings-grid">
                <label class="settings-field"><span>Schedule</span><select name="settings[schedule]"><option value="daily" @selected(old('settings.schedule', $settingsValues['schedule'] ?? 'daily') === 'daily')>Daily</option><option value="weekly" @selected(old('settings.schedule', $settingsValues['schedule'] ?? 'daily') === 'weekly')>Weekly</option><option value="off" @selected(old('settings.schedule', $settingsValues['schedule'] ?? 'daily') === 'off')>Off</option></select></label>
                <label class="settings-field"><span>Keep Most Recent Backups</span><input type="number" min="1" max="365" name="settings[retention]" value="{{ old('settings.retention', $settingsValues['retention'] ?? 30) }}"></label>
                <label class="settings-field"><span>Off-site Storage Path</span><input name="settings[offsite_path]" value="{{ old('settings.offsite_path', $settingsValues['offsite_path'] ?? '') }}" placeholder="Optional storage path"></label>
              </div>
              <div class="settings-checks" style="margin-top:16px"><label class="settings-check"><input type="hidden" name="settings[encryption_enabled]" value="0"><input type="checkbox" name="settings[encryption_enabled]" value="1" @checked((bool) old('settings.encryption_enabled', $settingsValues['encryption_enabled'] ?? true))>Encrypt backup files</label></div>
              <div class="settings-info-note"><strong>Backup status:</strong> {{ $settingsValues['last_result'] ?? 'No backup result has been recorded.' }} @if (!empty($settingsValues['last_result_at']))<span>Last run: {{ $settingsValues['last_result_at'] }}</span>@endif</div>
              <div class="settings-warning-note"><strong>Important:</strong> Backup scheduling, off-site transfer, and restore workflows are not yet available in the portal. These preferences are saved for the backup module.</div>
              <div class="settings-actions"><button class="settings-btn settings-btn-primary" type="submit">Save Backup Preferences</button></div>
            </section>
          </form>
        @elseif ($settingsSection === 'notifications')
          <form method="POST" action="{{ route('client.portal.settings.update', ['slug' => $client->slug]) }}">
            @csrf<input type="hidden" name="section" value="notifications">
            <section class="settings-card">
              <h3>Operational Alerts</h3><p>Select the events for which the system should notify the firm.</p>
              <div class="settings-checks">
                @foreach (['failed_backup' => 'Failed backup', 'ledger_verification' => 'Failed ledger verification', 'credit_limit' => 'Credit limit exceeded', 'period_closing' => 'Period-closing reminder'] as $field => $label)
                  <label class="settings-check"><input type="hidden" name="settings[{{ $field }}]" value="0"><input type="checkbox" name="settings[{{ $field }}]" value="1" @checked((bool) old('settings.'.$field, $settingsValues[$field] ?? true))>{{ $label }}</label>
                @endforeach
              </div>
            </section>
            <section class="settings-card">
              <h3>Delivery Channels</h3><p>Choose the channels used for configured operational alerts.</p>
              <div class="settings-checks">
                <label class="settings-check"><input type="hidden" name="settings[email_enabled]" value="0"><input type="checkbox" name="settings[email_enabled]" value="1" @checked((bool) old('settings.email_enabled', $settingsValues['email_enabled'] ?? true))>Email</label>
                <label class="settings-check"><input type="hidden" name="settings[whatsapp_enabled]" value="0"><input type="checkbox" name="settings[whatsapp_enabled]" value="1" @checked((bool) old('settings.whatsapp_enabled', $settingsValues['whatsapp_enabled'] ?? false))>WhatsApp link</label>
              </div>
              <div class="settings-warning-note"><strong>Note:</strong> These preferences are saved, but automated notification delivery is not yet configured.</div>
              <div class="settings-actions"><button class="settings-btn settings-btn-primary" type="submit">Save Notification Settings</button></div>
            </section>
          </form>
        @elseif ($settingsSection === 'ai')
          <form method="POST" action="{{ route('client.portal.settings.update', ['slug' => $client->slug]) }}">
            @csrf<input type="hidden" name="section" value="ai">
            <section class="settings-card">
              <h3>AI Provider</h3><p>Choose a provider and model. API keys are stored encrypted and are never displayed after saving.</p>
              <div class="settings-grid">
                <label class="settings-field"><span>Provider</span><select name="settings[provider]">
                  @foreach (['openai' => 'OpenAI', 'anthropic' => 'Anthropic Claude', 'xai' => 'xAI Grok', 'gemini' => 'Google Gemini'] as $value => $label)<option value="{{ $value }}" @selected(old('settings.provider', $settingsValues['provider'] ?? 'openai') === $value)>{{ $label }}</option>@endforeach
                </select></label>
                <label class="settings-field"><span>Model Name</span><input name="settings[model]" value="{{ old('settings.model', $settingsValues['model'] ?? 'gpt-4o-mini') }}" maxlength="120" required></label>
                <label class="settings-field settings-password-field"><span>API Key</span><input type="password" name="ai_api_key" autocomplete="new-password" maxlength="500" placeholder="{{ $aiConfigured ? 'Leave blank to keep the saved key' : 'Paste provider API key' }}"><button class="settings-password-toggle" type="button" data-password-toggle aria-label="Show API key" title="Show API key"><svg data-password-eye-open viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg data-password-eye-closed viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9"/><path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/></svg></button><small class="settings-help">The key is sent to the server over this form and encrypted before storage.</small></label>
                <div class="settings-field"><span>Saved Key</span><div class="settings-info-note" style="margin:0">@if ($aiConfigured)Configured · ending in {{ $aiKeyLastFour }}@else No key saved @endif</div></div>
              </div>
              <div class="settings-actions">
                <label class="settings-check" style="margin-right:auto"><input type="hidden" name="remove_ai_api_key" value="0"><input type="checkbox" name="remove_ai_api_key" value="1">Remove saved API key</label>
                <button class="settings-btn" type="submit" formaction="{{ route('client.portal.settings.ai-test', ['slug' => $client->slug]) }}">Test connection &amp; save</button>
                <button class="settings-btn settings-btn-primary" type="submit">Save AI Settings</button>
              </div>
              <p class="settings-help" style="margin-top:12px">@if ($aiConnectionVerifiedAt)Connection verified on {{ $aiConnectionVerifiedAt }}.@else The AI Agent cannot be enabled until the provider connection is verified.@endif</p>
            </section>
            <section class="settings-card">
              <h3>Access & Privacy</h3><p>The agent is read-only. It must not create, edit, or delete business records.</p>
              <div class="settings-grid">
                <label class="settings-field"><span>Privacy Mode</span><select name="settings[privacy_mode]">
                  <option value="mask" @selected(old('settings.privacy_mode', $settingsValues['privacy_mode'] ?? 'mask') === 'mask')>Mask personal names (recommended)</option>
                  <option value="aggregate_only" @selected(old('settings.privacy_mode', $settingsValues['privacy_mode'] ?? 'mask') === 'aggregate_only')>Aggregate totals only</option>
                  <option value="full" @selected(old('settings.privacy_mode', $settingsValues['privacy_mode'] ?? 'mask') === 'full')>Full context (Admin opt-in)</option>
                </select></label>
                <label class="settings-field"><span>Per-user Daily Request Limit</span><input type="number" name="settings[daily_limit]" min="1" max="1000" value="{{ old('settings.daily_limit', $settingsValues['daily_limit'] ?? 30) }}"></label>
                <label class="settings-field"><span>Monthly Token Cap</span><input type="number" name="settings[monthly_token_cap]" min="1000" max="10000000" step="1000" value="{{ old('settings.monthly_token_cap', $settingsValues['monthly_token_cap'] ?? 100000) }}"></label>
              </div>
              <div class="settings-checks" style="margin-top:16px">
                @php $aiAllowedRoles = old('settings.allowed_roles', $settingsValues['allowed_roles'] ?? ['admin']); @endphp
                @foreach (['admin' => 'Admin', 'deo' => 'Data Entry Operator', 'viewer' => 'Viewer'] as $value => $label)
                  <label class="settings-check"><input type="checkbox" name="settings[allowed_roles][]" value="{{ $value }}" @checked(in_array($value, $aiAllowedRoles, true))>{{ $label }} can use AI</label>
                @endforeach
              </div>
              <div class="settings-warning-note"><strong>Privacy:</strong> Do not include phone numbers, addresses, bank details, or free-text narration in prompts. The submitted prompt is sent to the selected provider; database-field masking is not implemented yet.</div>
              <div class="settings-warning-note"><strong>Full mode:</strong> This mode is off by default and should only be enabled after an Admin review.</div>
              <div class="settings-warning-note"><strong>Runtime status:</strong> Provider verification and the enable switch are active. Privacy filtering, per-user role enforcement, and daily/monthly usage caps are not yet implemented in the reporting-agent runtime.</div>
              <div class="settings-checks">
                <label class="settings-check"><input type="hidden" name="settings[consent_accepted]" value="0"><input type="checkbox" name="settings[consent_accepted]" value="1" @checked((bool) old('settings.consent_accepted', $settingsValues['consent_accepted'] ?? false))>I acknowledge that AI requests are sent to the selected third-party provider.</label>
                <label class="settings-check"><input type="hidden" name="settings[enabled]" value="0"><input type="checkbox" name="settings[enabled]" value="1" @checked((bool) old('settings.enabled', $settingsValues['enabled'] ?? false))>Enable AI Agent</label>
              </div>
              <div class="settings-info-note"><strong>Kill switch:</strong> Uncheck Enable AI Agent and save to disable AI immediately.</div>
              <div class="settings-actions"><button class="settings-btn settings-btn-primary" type="submit">Save AI Settings</button></div>
            </section>
          </form>
        @elseif ($settingsSection === 'updates')
          <form method="POST" action="{{ route('client.portal.settings.update', ['slug' => $client->slug]) }}">
            @csrf<input type="hidden" name="section" value="updates">
            <section class="settings-card">
              <h3>Update Preferences</h3><p>Choose the release channel and how updates should be approved.</p>
              <div class="settings-grid">
                <label class="settings-field"><span>Update Channel</span><select name="settings[channel]"><option value="stable" @selected(old('settings.channel', $settingsValues['channel'] ?? 'stable') === 'stable')>Stable</option><option value="beta" @selected(old('settings.channel', $settingsValues['channel'] ?? 'stable') === 'beta')>Beta</option></select></label>
                <label class="settings-field"><span>Approval Mode</span><select name="settings[approval_mode]"><option value="admin_approval" @selected(old('settings.approval_mode', $settingsValues['approval_mode'] ?? 'admin_approval') === 'admin_approval')>Admin approval first</option><option value="automatic" @selected(old('settings.approval_mode', $settingsValues['approval_mode'] ?? 'admin_approval') === 'automatic')>Automatic at night</option></select></label>
              </div>
              <div class="settings-warning-note"><strong>Note:</strong> Update delivery is not enabled in the current portal. These preferences are saved for the update module.</div>
              <div class="settings-actions"><button class="settings-btn settings-btn-primary" type="submit">Save Update Settings</button></div>
            </section>
          </form>
        @else
          <nav class="settings-health-tabs" aria-label="Health Check sections">
            <a class="settings-health-tab {{ $healthTab === 'system' ? 'active' : '' }}" href="{{ route('client.portal.settings', ['slug' => $client->slug, 'section' => 'health', 'health_tab' => 'system']) }}" @if ($healthTab === 'system') aria-current="page" @endif>System Health</a>
            <a class="settings-health-tab {{ $healthTab === 'audit' ? 'active' : '' }}" href="{{ route('client.portal.settings', ['slug' => $client->slug, 'section' => 'health', 'health_tab' => 'audit']) }}" @if ($healthTab === 'audit') aria-current="page" @endif>Audit Log</a>
          </nav>
          @if ($healthTab === 'system')
            <section class="settings-card">
              <h3>System Health</h3>
              <p>Review warnings before posting. Automatic posting blocks for incomplete health checks are not yet connected.</p>
              <div class="settings-health-list">
                @foreach ($healthChecks as $check)
                  <div class="settings-health-item">
                    <strong>{{ $check['label'] }}</strong>
                    <span>{{ $check['detail'] }}</span>
                    <span class="settings-badge {{ $check['healthy'] ? '' : 'warning' }}"><span class="settings-status"></span>{{ $check['healthy'] ? 'Ready' : 'Review' }}</span>
                  </div>
                @endforeach
              </div>
            </section>
          @else
            <section class="settings-card">
              <h3>Audit Log</h3>
              <p>Review all recorded settings changes, including who made them and the before-and-after values.</p>
              @if ($settingsAudit !== [])
                <div class="settings-audit-list">
                  @foreach ($settingsAudit as $audit)
                    <article class="settings-audit-item">
                      <div class="settings-audit-heading">
                        <div class="settings-audit-actor">
                          <strong>{{ $settingsNavigation[$audit['section'] ?? ''] ?? 'Settings' }}</strong>
                          <span>{{ $audit['actor'] ?? 'Client Admin' }}@if (! empty($audit['ip_address'])) · {{ $audit['ip_address'] }}@endif</span>
                        </div>
                        <time>{{ $audit['changed_at'] ?? '' }}</time>
                      </div>
                      <div class="settings-audit-changes">
                        @forelse ($audit['changes'] ?? [] as $change)
                          <div class="settings-audit-change">
                            <strong>{{ $change['field'] }}</strong>
                            <span class="settings-audit-value">{{ $change['before'] }}</span>
                            <span class="settings-audit-arrow" aria-label="changed to">→</span>
                            <span class="settings-audit-value">{{ $change['after'] }}</span>
                          </div>
                        @empty
                          <span class="muted">No field-level values were recorded for this activity.</span>
                        @endforelse
                      </div>
                    </article>
                  @endforeach
                </div>
              @else
                <p>No settings activity has been recorded yet.</p>
              @endif
            </section>
          @endif
        @endif
      </section>
    </div>
  @elseif ($page === 'analysis')
    <section class="card">
      <h2>تجزیاتی صفحہ</h2>
      <p class="muted">یہ صفحہ ابھی تیاری میں ہے۔ یہاں فروخت شدہ مال، اگراہی، منافع و نقصان اور انوینٹری کا تجزیہ دکھایا جائے گا۔</p>
    </section>
  @elseif ($page === 'ledger.party')
    <section class="card">
      <form method="GET" action="{{ route('client.portal.ledger.party', ['slug' => $client->slug]) }}" class="grid">
        <label>اکاؤنٹ<select name="account_id"><option value="">تمام اکاؤنٹس</option>@foreach ($accounts as $account)<option value="{{ $account->id }}" @selected(request('account_id') == $account->id)>{{ $account->name_ur }} ({{ $account->code }})</option>@endforeach</select></label>
        <label>شروع تاریخ<input type="date" name="from" value="{{ request('from') }}"></label>
        <label>اختتام تاریخ<input type="date" name="to" value="{{ request('to') }}"></label>
        <div class="actions"><button type="submit">رپورٹ دیکھیں</button></div>
      </form>
    </section>
  @elseif (in_array($page, ['reports.dailybook', 'reports.cash'], true))
    <section class="card">
      <form method="GET" action="{{ url()->current() }}" class="grid">
        <label>شروع تاریخ<input type="date" name="from" value="{{ request('from', now()->toDateString()) }}"></label>
        <label>اختتام تاریخ<input type="date" name="to" value="{{ request('to', now()->toDateString()) }}"></label>
        <div class="actions"><button type="submit">رپورٹ دیکھیں</button></div>
      </form>
    </section>
  @endif

  @if ($rows->isNotEmpty())
    <section class="card table-wrap">
      <table>
        <thead><tr>@foreach (array_keys((array) $rows->first()) as $column)<th>{{ str_replace('_', ' ', $column) }}</th>@endforeach</tr></thead>
        <tbody>
          @foreach ($rows as $row)
            <tr>@foreach ((array) $row as $value)<td>{{ is_bool($value) ? ($value ? 'Yes' : 'No') : $value }}</td>@endforeach</tr>
          @endforeach
        </tbody>
      </table>
    </section>
  @elseif (in_array($page, ['accounts.index', 'bills.index', 'reports.dailybook', 'reports.cash', 'reports.balance', 'reports.agrai', 'ledger.party', 'ledger.banam', 'stock.ledger'], true))
    <section class="card muted">اس وقت دکھانے کے لیے کوئی ریکارڈ موجود نہیں۔</section>
  @endif
</main>
@if ($page === 'settings')
  <script>
  document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = button.parentElement.querySelector('input[type="password"], input[type="text"]');
    const openEye = button.querySelector('[data-password-eye-open]');
    const closedEye = button.querySelector('[data-password-eye-closed]');
    const isVisible = input?.type === 'text';
    const passwordDescription = button.getAttribute('aria-label')?.replace(/^(Show|Hide)\s+/i, '') || 'password';

    button.dataset.passwordVisible = String(isVisible);
    if (openEye && closedEye) {
      openEye.hidden = isVisible;
      closedEye.hidden = !isVisible;
    }
    button.setAttribute('aria-label', `${isVisible ? 'Hide' : 'Show'} ${passwordDescription}`);
    button.title = `${isVisible ? 'Hide' : 'Show'} ${passwordDescription}`;

    button.addEventListener('click', () => {
      const passwordInput = button.parentElement.querySelector('input[type="password"], input[type="text"]');
      const visibleEye = button.querySelector('[data-password-eye-open]');
      const hiddenEye = button.querySelector('[data-password-eye-closed]');
      if (!passwordInput || !visibleEye || !hiddenEye) {
        return;
      }

      const shouldShowPassword = passwordInput.type === 'password';
      passwordInput.type = shouldShowPassword ? 'text' : 'password';
      button.dataset.passwordVisible = String(shouldShowPassword);
      visibleEye.hidden = shouldShowPassword;
      hiddenEye.hidden = !shouldShowPassword;
      const label = button.getAttribute('aria-label')?.replace(/^(Show|Hide)\s+/i, '') || 'password';
      const actionLabel = `${shouldShowPassword ? 'Hide' : 'Show'} ${label}`;
      button.setAttribute('aria-label', actionLabel);
      button.title = actionLabel;
    });
  });

  const userFormPanel = document.querySelector('.settings-user-form-panel');
  if (userFormPanel) {
    const userForm = userFormPanel.querySelector('[data-user-form]');
    const userFormBackdrop = document.querySelector('.settings-user-form-backdrop');
    const userFormMode = userForm.querySelector('[data-user-form-mode]');
    const userFormTarget = userForm.querySelector('[data-user-form-target]');
    const userFormMethod = userForm.querySelector('[data-user-form-method]');
    const userFormTitle = userFormPanel.querySelector('[data-user-form-title]');
    const userFormSubmit = userFormPanel.querySelector('[data-user-form-submit]');
    const userFormDescription = userFormPanel.querySelector('[data-user-form-description]');
    const userNameInput = userForm.querySelector('input[name="name"]');
    const userEmailInput = userForm.querySelector('input[name="email"]');
    const userUsernameInput = userForm.querySelector('input[name="username"]');
    const userRoleInput = userForm.querySelector('select[name="role"]');
    const userPasswordInput = userForm.querySelector('input[name="password"]');
    const userPasswordConfirmationInput = userForm.querySelector('input[name="password_confirmation"]');
    const userPasswordFields = userFormPanel.querySelectorAll('[data-user-password-field]');
    const userPasswordLabel = userFormPanel.querySelector('[data-user-password-label]');
    const userAvatarInput = userForm.querySelector('input[name="avatar"]');
    const userAvatarPreview = document.getElementById('client-user-avatar-preview');
    let lastDrawerTrigger = null;

    const setAvatarPreview = (avatarUrl, name) => {
      if (!userAvatarPreview) {
        return;
      }

      userAvatarPreview.replaceChildren();
      if (avatarUrl) {
        const image = document.createElement('img');
        image.src = avatarUrl;
        image.alt = 'Profile picture preview';
        userAvatarPreview.append(image);
      } else {
        userAvatarPreview.textContent = (name || 'U').trim().slice(0, 1).toLocaleUpperCase();
      }
    };

    const configureUserForm = (mode, user = null, preserveValues = false) => {
      if (!preserveValues) {
        userForm.reset();
        userForm.querySelector('[name="_token"]').value = userForm.querySelector('[name="_token"]').defaultValue;
      }

      const isCreate = mode === 'create';
      const isOwnProfile = mode === 'self';
      const adminFields = userFormPanel.querySelectorAll('[data-user-admin-field]');
      const canChangeOwnPassword = userFormPanel.dataset.canChangeOwnPassword === 'true';
      userForm.action = isCreate
        ? userFormPanel.dataset.storeUrl
        : isOwnProfile
          ? userFormPanel.dataset.profileUrl
          : user?.dataset.userUpdateUrl || '';
      userFormMethod.disabled = isCreate;
      userFormMethod.value = 'PUT';
      userFormMode.value = mode;
      userFormTarget.value = user?.dataset.userId || '';
      userNameInput.value = preserveValues ? userNameInput.value : user?.dataset.userName || '';
      userNameInput.disabled = false;
      if (userEmailInput) {
        userEmailInput.disabled = isOwnProfile;
      }
      if (userUsernameInput) {
        userUsernameInput.disabled = isOwnProfile;
      }
      if (userRoleInput) {
        userRoleInput.disabled = isOwnProfile;
      }
      if (userPasswordInput) {
        userPasswordInput.disabled = isOwnProfile;
        userPasswordInput.required = isCreate;
      }
      if (userPasswordConfirmationInput) {
        userPasswordConfirmationInput.disabled = isOwnProfile;
        userPasswordConfirmationInput.required = isCreate;
      }
      if (!preserveValues && isCreate) {
        userNameInput.value = '';
        if (userEmailInput) {
          userEmailInput.value = '';
        }
        if (userUsernameInput) {
          userUsernameInput.value = '';
        }
        if (userRoleInput) {
          userRoleInput.value = 'data_entry_operator';
        }
      }
      if (userEmailInput) {
        userEmailInput.value = preserveValues ? userEmailInput.value : user?.dataset.userEmail || '';
      }
      if (userUsernameInput) {
        userUsernameInput.value = preserveValues ? userUsernameInput.value : user?.dataset.userUsername || '';
      }
      if (userRoleInput && !preserveValues && user?.dataset.userRole) {
        userRoleInput.value = user.dataset.userRole;
      }

      adminFields.forEach((field) => {
        field.hidden = isOwnProfile;
        field.querySelectorAll('input,select').forEach((input) => {
          input.disabled = isOwnProfile;
        });
      });
      userPasswordFields.forEach((field) => {
        field.hidden = isOwnProfile && !canChangeOwnPassword;
        field.querySelectorAll('input').forEach((input) => {
          input.disabled = isOwnProfile && !canChangeOwnPassword;
        });
      });
      if (userPasswordLabel) {
        userPasswordLabel.textContent = isCreate ? 'Password' : 'New Password (optional)';
      }

      if (isCreate) {
        userFormTitle.textContent = 'Create Workspace User';
        userFormSubmit.textContent = 'Create User';
        userFormDescription.textContent = 'Create a secure login for a team member.';
      } else if (isOwnProfile) {
        userFormTitle.textContent = 'Edit My Profile';
        userFormSubmit.textContent = 'Save Profile';
        userFormDescription.textContent = 'Update only your display name and profile picture.';
      } else {
        userFormTitle.textContent = 'Edit Workspace User';
        userFormSubmit.textContent = 'Save User';
        userFormDescription.textContent = 'Update this user account and access role.';
      }

      if (userAvatarInput) {
        userAvatarInput.value = '';
      }
      if (!preserveValues) {
        setAvatarPreview(isCreate ? '' : user?.dataset.userAvatar || '', userNameInput.value);
      }
    };

    const openUserForm = (mode, user = null, trigger = null, preserveValues = false) => {
      configureUserForm(mode, user, preserveValues);
      lastDrawerTrigger = trigger;
      userFormPanel.inert = false;
      userFormPanel.setAttribute('aria-hidden', 'false');
      userFormBackdrop.setAttribute('aria-hidden', 'false');
      document.body.classList.add('user-drawer-open');
      window.requestAnimationFrame(() => {
        userFormPanel.querySelector('input:not([type="hidden"]):not(:disabled)')?.focus();
      });
    };

    const closeUserForm = () => {
      if (!document.body.classList.contains('user-drawer-open')) {
        return;
      }

      document.body.classList.remove('user-drawer-open');
      userFormPanel.setAttribute('aria-hidden', 'true');
      userFormPanel.inert = true;
      userFormBackdrop.setAttribute('aria-hidden', 'true');
      if (lastDrawerTrigger) {
        lastDrawerTrigger.focus();
      }
    };

    userFormPanel.inert = true;
    document.querySelectorAll('[data-user-form-open="create"]').forEach((button) => {
      button.addEventListener('click', () => openUserForm('create', null, button));
    });

    document.querySelectorAll('[data-edit-user]').forEach((button) => {
      button.addEventListener('click', () => {
        const rowMenu = document.getElementById(button.dataset.rowMenuId);
        if (rowMenu) {
          closeRowMenu(rowMenu);
        }
        openUserForm(button.dataset.userMode, button, button);
      });
    });

    document.querySelector('.settings-user-form-close')?.addEventListener('click', closeUserForm);
    document.querySelector('[data-user-form-cancel]')?.addEventListener('click', closeUserForm);
    userFormBackdrop?.addEventListener('click', closeUserForm);

    const positionRowMenu = (details) => {
      const summary = details._userMenuTrigger;
      const menu = details._userMenuElement;
      if (!summary || !menu) {
        return;
      }

      const triggerBounds = summary.getBoundingClientRect();
      const menuBounds = menu.getBoundingClientRect();
      const left = Math.max(12, Math.min(
        triggerBounds.right - menuBounds.width,
        window.innerWidth - menuBounds.width - 12,
      ));
      const fitsBelow = triggerBounds.bottom + menuBounds.height + 8 <= window.innerHeight;
      const top = fitsBelow
        ? triggerBounds.bottom + 6
        : Math.max(12, triggerBounds.top - menuBounds.height - 6);

      menu.style.left = `${left}px`;
      menu.style.top = `${top}px`;
    };

    const closeRowMenu = (details) => {
      const menu = details._userMenuElement;
      details.removeAttribute('open');
      if (menu && menu.parentElement !== details) {
        menu.classList.remove('is-floating');
        details.append(menu);
        menu.style.removeProperty('left');
        menu.style.removeProperty('top');
      }
    };

    document.querySelectorAll('.settings-user-row-menu').forEach((details) => {
      details.addEventListener('toggle', () => {
        const menu = details._userMenuElement || details.querySelector('[data-row-user-menu]');
        if (!menu) {
          return;
        }

        details._userMenuElement = menu;
        details._userMenuTrigger = details.querySelector('.settings-user-menu-trigger');
        if (details.open) {
          document.body.append(menu);
          menu.classList.add('is-floating');
          window.requestAnimationFrame(() => positionRowMenu(details));
        } else if (menu.parentElement !== details) {
          menu.classList.remove('is-floating');
          details.append(menu);
          menu.style.removeProperty('left');
          menu.style.removeProperty('top');
        }
      });
    });

    document.addEventListener('click', (event) => {
      document.querySelectorAll('.settings-user-row-menu[open]').forEach((details) => {
        const menu = details._userMenuElement || details.querySelector('[data-row-user-menu]');
        if (!details.contains(event.target) && !menu?.contains(event.target)) {
          closeRowMenu(details);
        }
      });
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        closeUserForm();
        document.querySelectorAll('.settings-user-row-menu[open]').forEach(closeRowMenu);
      }
    });

    window.addEventListener('resize', () => {
      document.querySelectorAll('.settings-user-row-menu[open]').forEach(positionRowMenu);
    });
    document.querySelector('.settings-table-wrap')?.addEventListener('scroll', () => {
      document.querySelectorAll('.settings-user-row-menu[open]').forEach(positionRowMenu);
    }, { passive: true });

    const initialMode = userFormPanel.dataset.initialMode;
    if (initialMode) {
      const targetId = userFormPanel.dataset.initialUserId;
      const initialUser = Array.from(document.querySelectorAll('[data-edit-user]'))
        .find((button) => button.dataset.userId === targetId && button.dataset.userMode === initialMode)
        || Array.from(document.querySelectorAll('[data-edit-user]'))
          .find((button) => button.dataset.userId === targetId);
      openUserForm(initialMode, initialUser || null, null, true);
    }
  }

  document.querySelectorAll('[data-preview-target]').forEach((input) => {
      input.addEventListener('change', () => {
        const file = input.files?.[0];
        const preview = document.getElementById(input.dataset.previewTarget);
        if (!file || !preview) {
          return;
        }

        const previousUrl = preview.dataset.objectUrl;
        if (previousUrl) {
          URL.revokeObjectURL(previousUrl);
        }

        const objectUrl = URL.createObjectURL(file);
        preview.dataset.objectUrl = objectUrl;
        const image = document.createElement('img');
        image.src = objectUrl;
        image.alt = 'Selected image preview';
        preview.replaceChildren(image);
      });
    });

    document.querySelectorAll('.settings-profile-menu').forEach((menu) => {
      document.addEventListener('click', (event) => {
        if (!menu.contains(event.target)) {
          menu.removeAttribute('open');
        }
      });
    });
  </script>
@endif
</body>
</html>
