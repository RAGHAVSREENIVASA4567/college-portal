$(function () {
  const inr = n => '₹' + Number(n).toLocaleString('en-IN', {minimumFractionDigits: 2});
  const esc = s => $('<div>').text(s ?? '').html();                       // escape output (XSS safe)
  const badge = s => `<span class="badge ${esc(s)}">${esc(s)}</span>`;
  const fmtDate = s => (s || '').substring(0, 10);
  let loggedIn = false, fee = null, loaded = {};

  function flash(ok, text) {
    $('#msg').attr('class', ok ? 'ok' : 'bad').text((ok ? '✅ ' : '⚠️ ') + text).hide().fadeIn(150);
    clearTimeout(flash.t); flash.t = setTimeout(() => $('#msg').fadeOut(300), 6000);
  }
  function api(action, data, cb) {                                          // AJAX helper (no page reload)
    return $.ajax({url: 'api.php?action=' + action, method: 'POST', data: data || {}, dataType: 'json'})
      .done(r => cb && cb(r))
      .fail(x => {
        const r = x.responseJSON;
        if (x.status === 401) { setLogged(false); flash(false, r ? r.message : 'Please log in.'); }
        else flash(false, r ? r.message : 'Server error. Check PHP/MySQL setup.');
      });
  }

  /* ---------- jQuery tab navigation ---------- */
  function showTab(t) {
    $('.tab').removeClass('active').filter(`[data-tab=${t}]`).addClass('active');
    $('.panel').hide(); $('#' + t).fadeIn(150);
    $('#loginbox').toggle(!loggedIn && t !== 'admission');
    if (!loggedIn && t !== 'admission') { $('.panel:visible').hide(); return; }
    ({home: loadHome, admission: loadAdmission, fees: loadFees, leave: loadLeave, profile: loadProfile, status: loadStatus})[t]?.();
  }
  $('.tab').on('click', function () { showTab($(this).data('tab')); });

  function setLogged(v, name) {
    loggedIn = v;
    $('#userbox').html(v ? `👋 ${esc(name || '')} <button class="btn sm ghost" id="logout">Logout</button>` : '');
    if (!v) showTab('home');
  }
  $(document).on('click', '#logout', () => api('logout', {}, r => { setLogged(false); flash(true, r.message); }));
  $('#loginForm').on('submit', function (e) {
    e.preventDefault();
    api('login', $(this).serialize(), r => {
      if (!r.ok) return flash(false, r.message);
      loggedIn = true; flash(true, r.message); showTab('home');
    });
  });

  /* ---------- validation helpers (client side) ---------- */
  const rules = {
    email: v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || 'Enter a valid email',
    mobile: v => /^[6-9]\d{9}$/.test(v) || 'Enter a valid 10-digit mobile number',
    percentage: v => (!isNaN(v) && v >= 0 && v <= 100) || 'Enter a number between 0 and 100',
    dob: v => new Date(v) < new Date() || 'DOB must be in the past'
  };
  function validate($f) {
    let ok = true; $f.find('.err').remove(); $f.find('.invalid').removeClass('invalid');
    $f.find('[name]').each(function () {
      const $i = $(this), v = $.trim($i.val()); let m = true;
      if ($i.prop('required') && !v) m = 'This field is required';
      else if (v && rules[this.name]) m = rules[this.name](v);
      if (m !== true) { ok = false; $i.addClass('invalid').after(`<span class="err">${m}</span>`); }
    });
    return ok;
  }
  $('form').on('input change', 'input,select,textarea', function () { $(this).removeClass('invalid').next('.err').remove(); });

  /* ---------- Dashboard ---------- */
  function loadHome() {
    api('dashboard', {}, r => {
      const d = r.data, f = d.fee, pct = f.total_fee ? Math.round(f.paid / f.total_fee * 100) : 0;
      setLogged(true, d.student.name);
      $('#welcome').text('Welcome, ' + d.student.name + '!');
      $('#welcomeSub').text(d.student.register_no + ' · ' + d.student.course_name + ' · ' + d.student.email);
      const lv = d.leave.length ? d.leave.map(l => `${l.n} ${badge(l.status)}`).join(' ') : '<span class="muted">No requests</span>';
      $('#stats').html(`
        <div class="stat"><small>Admission Status</small><b>${d.admission ? badge(d.admission.status) : '-'}</b><br><small>${esc(d.admission?.reference_no)}</small></div>
        <div class="stat"><small>Total Fee</small><b>${inr(f.total_fee)}</b></div>
        <div class="stat"><small>Amount Paid</small><b>${inr(f.paid)}</b><div class="bar"><i style="width:${pct}%"></i></div></div>
        <div class="stat"><small>Pending Fee</small><b>${inr(f.pending)}</b></div>
        <div class="stat"><small>Leave Applications</small><b style="font-size:1rem">${lv}</b></div>`);
    });
  }

  /* ---------- Admission ---------- */
  api('courses', {}, r => $('#courseSel').html('<option value="">Select course</option>' + r.data.map(c => `<option value="${c.course_id}">${esc(c.course_name)}</option>`).join('')));
  function summary(title, rows, extra) {
    return `<div class="card doc"><h3>${title}</h3><dl>${rows.map(x => `<dt>${x[0]}</dt><dd>${x[1]}</dd>`).join('')}</dl>${extra || ''}
      <button class="btn ghost sm" onclick="window.print()" style="margin-top:12px">🖨 Print</button></div>`;
  }
  function admHtml(a) {
    return summary('Application Summary', [['Reference No', esc(a.reference_no)], ['Register No', esc(a.register_no)], ['Name', esc(a.name)], ['DOB / Gender', esc(a.dob) + ' / ' + esc(a.gender)],
      ['Email', esc(a.email)], ['Mobile', esc(a.mobile)], ['Address', esc(a.address)], ['Qualification', esc(a.qualifying_exam) + ' (' + esc(a.percentage) + '%)'],
      ['Course', esc(a.course_name)], ['Mode of Study', esc(a.study_mode)], ['Status', badge(a.status)], ['Applied On', esc(a.applied_on)]]);
  }
  function loadAdmission() {
    if (!loggedIn) return;
    api('dashboard', {}, r => {
      const ref = r.data.admission?.reference_no;
      if (!ref) return $('#admResult').empty();
      api('admission_summary', {ref}, result => $('#admResult').html(admHtml(result.data)));
    });
  }
  $('#admForm').on('submit', function (e) {
    e.preventDefault(); if (!validate($(this))) return flash(false, 'Please correct the highlighted fields.');
    api('admission', $(this).serialize(), r => {
      flash(r.ok, r.message); if (!r.ok) return;
      $('#admResult').html(admHtml(r.data)); this.reset(); loggedIn = true; setLogged(true, r.data.name);
      $('html,body').animate({scrollTop: $('#admResult').offset().top - 80}, 400);
    });
  });

  /* ---------- Fees ---------- */
  function loadFees() {
    api('fee_info', {}, r => {
      fee = r.data;
      $('#feeInfo').html(`<div class="stat"><small>Course</small><b style="font-size:1rem">${esc(fee.course_name)}</b></div>
        <div class="stat"><small>Total Fee</small><b>${inr(fee.total_fee)}</b></div><div class="stat"><small>Paid</small><b>${inr(fee.paid)}</b></div>
        <div class="stat"><small>Pending</small><b>${inr(fee.pending)}</b></div>`);
      $('#payAmt').attr('max', fee.pending).trigger('input');
    });
  }
  $('#payAmt').on('input', function () {                                    // dynamic calculation
    if (!fee) return; const a = parseFloat(this.value) || 0, rem = fee.pending - a;
    $('#remaining').text(rem < 0 ? 'Amount exceeds pending fee!' : inr(rem)).css('color', rem < 0 ? '#dc2626' : '#16a34a');
  });
  $('#feeForm').on('submit', function (e) {
    e.preventDefault(); const a = parseFloat($('#payAmt').val());
    if (!validate($(this))) return flash(false, 'Enter amount and method.');
    if (a > fee.pending) return flash(false, 'Amount exceeds the pending fee.');
    if (!confirm('Confirm payment of ' + inr(a) + '?')) return;
    api('pay', $(this).serialize(), r => {
      flash(r.ok, r.message); if (!r.ok) return;
      $('#receiptBox').html(receiptHtml(r.data));
      this.reset();
      loadFees();
      loadHome();
      loadAdmission();
      loadStatus();
    });
  });
  function receiptHtml(p) {
    return summary('Payment Receipt', [['Receipt No', esc(p.receipt_no)], ['Student', esc(p.name) + ' (' + esc(p.register_no) + ')'], ['Course', esc(p.course_name)],
      ['Amount Paid', inr(p.amount)], ['Method', esc(p.method)], ['Date', esc(p.paid_on)], ['Balance Pending', inr(p.pending_after)]]);
  }

  /* ---------- Leave ---------- */
  function leaveTable(rows, actions) {
    if (!rows.length) return '<p class="muted">No leave requests yet.</p>';
    return `<div class="table-wrap"><table><tr><th>Ref No</th><th>Type</th><th>From</th><th>To</th><th>Reason</th><th>Status</th>${actions ? '<th>Actions</th>' : ''}</tr>` +
      rows.map(l => `<tr><td>${esc(l.reference_no)}</td><td>${esc(l.leave_type)}</td><td>${esc(l.start_date)}</td><td>${esc(l.end_date)}</td><td>${esc(l.reason)}</td><td>${badge(l.status)}</td>` +
      (actions ? `<td>${l.status === 'Pending' ? `<button class="btn sm red lv-cancel" data-ref="${esc(l.reference_no)}">Cancel</button> <button class="btn sm lv-rev" data-s="Approved" data-ref="${esc(l.reference_no)}">Approve*</button> <button class="btn sm ghost lv-rev" data-s="Rejected" data-ref="${esc(l.reference_no)}">Reject*</button>` : '-'}</td>` : '') + '</tr>').join('') + '</table></div>' +
      (actions ? '<p class="muted">* Approve/Reject buttons simulate the college admin for demonstration.</p>' : '');
  }
  function loadLeave() {
    api('profile_get', {}, r => $('#lvReg').val(r.data.register_no));
    api('status', {}, r => $('#leaveTable').html(leaveTable(r.data.leaves, true)));
  }
  $('#leaveForm').on('submit', function (e) {
    e.preventDefault(); if (!validate($(this))) return flash(false, 'Please fill all required fields.');
    const f = this;
    if (f.end.value < f.start.value) { $(f.end).addClass('invalid'); return flash(false, 'End date cannot be earlier than start date.'); }
    api('leave', $(this).serialize(), r => { flash(r.ok, r.message); if (r.ok) { f.reason.value = ''; loadLeave(); } });
  });
  $(document).on('click', '.lv-cancel', function () { if (confirm('Cancel this leave request?')) api('leave_cancel', {ref: $(this).data('ref')}, r => { flash(r.ok, r.message); loadLeave(); }); });
  $(document).on('click', '.lv-rev', function () { api('leave_review', {ref: $(this).data('ref'), status: $(this).data('s')}, r => { flash(r.ok, r.message); loadLeave(); }); });

  /* ---------- Profile ---------- */
  function loadProfile() {
    api('profile_get', {}, r => {
      const p = r.data; const items = [['Name', p.name], ['Register No', p.register_no], ['Course', p.course_name], ['Date of Birth', p.dob], ['Gender', p.gender],
        ['Email', p.email], ['Mobile', p.mobile], ['Address', p.address], ['Qualification', p.qualifying_exam], ['Percentage', p.percentage + '%'], ['Study Mode', p.study_mode]];
      $('#profView').html(items.map(i => `<div class="stat"><small>${i[0]}</small><b style="font-size:1rem">${esc(i[1])}</b></div>`).join(''));
      const f = $('#profForm')[0]; f.email.value = p.email; f.mobile.value = p.mobile; f.address.value = p.address;
    });
  }
  $('#editToggle').on('click', () => $('#profForm').slideToggle(150));        // show/hide form section
  $('#profForm').on('submit', function (e) {
    e.preventDefault(); if (!validate($(this))) return flash(false, 'Please correct the highlighted fields.');
    api('profile_update', $(this).serialize(), r => { flash(r.ok, r.message); if (r.ok) { loadProfile(); $(this).slideUp(150); } });
  });

  /* ---------- Status ---------- */
  function loadStatus() {
    api('status', {}, r => {
      const d = r.data; $('#detail').empty();
      $('#stAdm').html('<div class="table-wrap"><table><tr><th>Ref No</th><th>Qualification</th><th>%</th><th>Mode</th><th>Status</th><th>Applied</th><th></th></tr>' +
        d.admissions.map(a => `<tr><td>${esc(a.reference_no)}</td><td>${esc(a.qualifying_exam)}</td><td>${esc(a.percentage)}</td><td>${esc(a.study_mode)}</td><td>${badge(a.status)}</td><td>${fmtDate(a.applied_on)}</td><td><button class="btn sm view-adm" data-ref="${esc(a.reference_no)}">View summary</button></td></tr>`).join('') + '</table></div>');
      $('#stPay').html(d.payments.length ? '<div class="table-wrap"><table><tr><th>Receipt No</th><th>Amount</th><th>Method</th><th>Date</th><th>Status</th><th></th></tr>' +
        d.payments.map(p => `<tr><td>${esc(p.receipt_no)}</td><td>${inr(p.amount)}</td><td>${esc(p.method)}</td><td>${fmtDate(p.paid_on)}</td><td>${badge('Paid')}</td><td><button class="btn sm view-rct" data-no="${esc(p.receipt_no)}">View receipt</button></td></tr>`).join('') + '</table></div>' : '<p class="muted">No payments yet.</p>');
      $('#stLeave').html(leaveTable(d.leaves, false));
    });
  }
  $(document).on('click', '.view-adm', function () { api('admission_summary', {ref: $(this).data('ref')}, r => $('#detail').html(admHtml(r.data))); });
  $(document).on('click', '.view-rct', function () { api('receipt', {no: $(this).data('no')}, r => $('#detail').html(receiptHtml(r.data))); });

  /* ---------- init ---------- */
  $.getJSON('api.php?action=dashboard').always(() => {}).done(r => { loggedIn = r.ok; setLogged(true, r.data.student.name); showTab('home'); }).fail(() => showTab('home'));
});
