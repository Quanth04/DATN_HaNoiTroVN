@once
<style>
    .rm-head { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:16px; flex-wrap:wrap; }
    .rm-title { font-family:Arial,Helvetica,sans-serif; font-size:1.25rem; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:9px; line-height:1.28; }
    .rm-card { background:#fff; border:1.5px solid #dbe4ef; border-radius:14px; box-shadow:0 10px 24px rgba(15,23,42,.06); padding:18px; margin-bottom:16px; }
    .rm-filter { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:16px; }
    .rm-filter .form-control,.rm-filter .form-select { min-width:180px; max-width:260px; }
    .rm-table { width:100%; border-collapse:separate; border-spacing:0; font-size:.84rem; }
    .rm-table th { color:#64748b; font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; border-bottom:1px solid #e2e8f0; padding:12px 10px; white-space:nowrap; }
    .rm-table td { border-bottom:1px solid #f1f5f9; padding:13px 10px; vertical-align:middle; color:#0f172a; }
    .rm-table tr:last-child td { border-bottom:0; }
    .rm-actions { display:flex; gap:6px; flex-wrap:wrap; justify-content:flex-end; }
    .rm-actions form { display:inline; }
    .rm-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; border:0; border-radius:9px; padding:8px 12px; font-family:Arial,Helvetica,sans-serif; font-weight:700; font-size:.86rem; line-height:1.2; letter-spacing:0; text-decoration:none; cursor:pointer; white-space:nowrap; }
    .rm-btn.primary { background:#10b981; color:#fff; }
    .rm-btn.blue { background:#2563eb; color:#fff; }
    .rm-btn.gray { background:#f1f5f9; color:#334155; }
    .rm-btn.red { background:#fee2e2; color:#b91c1c; }
    .rm-btn.orange { background:#fff7ed; color:#c2410c; }
    .rm-badge { display:inline-flex; align-items:center; justify-content:center; gap:5px; border-radius:999px; padding:6px 12px; font-family:Arial,Helvetica,sans-serif; font-weight:700; font-size:.82rem; line-height:1.2; letter-spacing:0; white-space:nowrap; min-width:max-content; }
    .rm-badge.green { background:#dcfce7; color:#15803d; }
    .rm-badge.gray { background:#f1f5f9; color:#475569; }
    .rm-badge.blue { background:#dbeafe; color:#1d4ed8; }
    .rm-badge.orange { background:#ffedd5; color:#c2410c; }
    .rm-badge.red { background:#fee2e2; color:#b91c1c; }
    .rm-form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
    .rm-form-grid .full { grid-column:1 / -1; }
    .rm-label { font-size:.84rem; font-weight:700; color:#0f172a; margin-bottom:6px; line-height:1.3; }
    .rm-empty { text-align:center; color:#64748b; padding:42px 12px; }
    .rm-money { font-weight:700; color:#0f766e; white-space:nowrap; }
    .rm-stats-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; }
    .rm-stat { border:1px solid #e2e8f0; border-radius:10px; padding:12px; background:#f8fafc; }
    .rm-stat span { display:block; color:#64748b; font-size:.8rem; font-weight:700; margin-bottom:4px; }
    .rm-stat strong { color:#0f172a; font-size:1.02rem; }
    .rm-meter-card { border:1.5px solid #dbe4ef; border-radius:12px; background:#f8fafc; padding:18px; margin-bottom:16px; }
    .rm-upload-zone { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; min-height:136px; border:1.5px dashed #60a5fa; border-radius:12px; background:#f1f5f9; color:#2563eb; cursor:pointer; text-align:center; }
    .rm-upload-zone small { color:#64748b; font-weight:500; }
    .rm-upload-icon { display:inline-flex; width:44px; height:44px; align-items:center; justify-content:center; border-radius:999px; background:#fff; color:#2563eb; font-size:1.35rem; }
    .rm-checkline { display:flex; gap:10px; align-items:flex-start; border:1.5px solid #dbe4ef; border-radius:10px; padding:12px 14px; background:#f8fafc; cursor:pointer; }
    .rm-checkline input { width:18px; height:18px; margin-top:2px; flex:0 0 auto; }
    .rm-checkline strong { display:block; color:#0f172a; font-size:.88rem; margin-bottom:3px; }
    .rm-checkline small { display:block; color:#64748b; line-height:1.45; }
    @media (max-width: 780px) {
        .rm-form-grid { grid-template-columns:1fr; }
        .rm-stats-grid { grid-template-columns:1fr; }
        .rm-table-wrap { overflow-x:auto; }
        .rm-table { min-width:760px; }
    }
</style>
@endonce
