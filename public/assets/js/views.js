import {h, icon, titleCase, badge, button, dateLabel} from './ui.js';

export const labels = {
  dashboard:'Dashboard', places:'Destinations', tours:'Tour plans', packages:'Tour packages',
  schedules:'Schedules', guides:'Tour guides', bookings:'Bookings', users:'User management',
  assigned:'Assigned tours', profile:'My profile', participants:'Participants',
  applications:'Guide applications', application:'My guide application', external:'External services'
};
export const descriptions = {
  places:'Explore destinations and the places that make each journey unique.',
  tours:'Browse and manage the tour plans behind your packages.',
  packages:'Explore tour packages, pricing and included destinations.',
  schedules:'Manage departures, availability and guide assignments.',
  guides:'Review professional profiles and verification status. Administrators manage verification decisions.',
  bookings:'Review booking requests, participants and status.',
  users:'Manage account roles and access to the workspace.',
  assigned:'Your scheduled departures and their participant lists.',
  profile:'Update your account details and password.',
  applications:'Review guide submissions and manage verification decisions.',
  application:'View your application status and review messages.'
};
export const roleName = role => ({admin:'Administrator', manager:'Manager', tour_guide:'Tour guide', customer:'Customer'}[role] || 'Guest');
export const staff = user => ['admin','manager'].includes(user?.role);
export function navigation(user) {
  if (user?.role === 'admin') return ['dashboard','users','applications','guides','places','tours','packages','schedules','bookings','profile'];
  if (user?.role === 'manager') return ['dashboard','tours','packages','schedules','guides','places','bookings','profile'];
  if (user?.role === 'tour_guide') return user.verification_status === 'approved' ?
    ['dashboard','tours','assigned','application','profile'] : ['application','profile'];
  return ['dashboard','places','packages','tours', ...(user ? ['bookings','external','profile'] : [])];
}
export function canEdit(kind, user) {
  return (staff(user) && ['places','packages','schedules'].includes(kind)) ||
    ((user?.role === 'tour_guide' || staff(user)) && kind === 'tours');
}
export function heading(kind, extra = '') {
  return '<div class="page-heading"><div><div class="eyebrow">Workspace</div><h1 class="page-title">' +
    h(labels[kind]) + '</h1><p>' + h(descriptions[kind] || '') + '</p></div><div class="actions">' + extra + '</div></div>';
}
export function dashboard(user, metrics) {
  const role = user?.role;
  const title = role === 'admin' ? 'Your operations overview' : role === 'manager' ? 'Plan the next departure' :
    role === 'tour_guide' ? 'Your guide workspace' : role === 'customer' ? 'Your travel workspace' : 'Discover your next tour';
  const intro = role === 'admin' ? 'Manage accounts, destinations and bookings from one workspace.' :
    role === 'manager' ? 'Coordinate packages, schedules and guides for every journey.' :
    role === 'tour_guide' ? 'Review assigned departures, tour plans and participant lists.' :
    role === 'customer' ? 'Explore packages and keep track of your booking requests.' :
    'Explore destinations and tour packages, then sign in to manage your bookings.';
  const target = role === 'tour_guide' ? 'assigned' : staff(user) ? 'schedules' : 'packages';
  const cta = role === 'tour_guide' ? 'View assigned tours' : staff(user) ? 'View schedules' : 'Explore packages';
  return '<section class="hero"><div class="hero-content"><div class="eyebrow">' + h(roleName(role)) +
    ' workspace</div><h1>' + h(title) + '</h1><p>' + h(intro) + '</p><a class="button" href="#' + target + '">' +
    h(cta) + ' ' + icon('arrow') + '</a></div></section>' +
    '<div class="section-head"><h2>Workspace overview</h2><span class="muted">Live from the API</span></div>' +
    '<div class="stats">' + metrics.map(m => '<a class="stat quick-link" href="#' + h(m.kind) + '"><span class="stat-icon">' +
      icon(m.kind) + '</span><span><strong>' + h(m.count) + '</strong><small>' + h(labels[m.kind]) + '</small></span></a>').join('') + '</div>' +
    '<div class="section-head"><h2>Quick access</h2></div><div class="cards">' +
    navigation(user).filter(k => !['dashboard','profile'].includes(k)).slice(0,6).map(k =>
      '<a class="card quick-link" href="#' + k + '"><span class="stat-icon">' + icon(k) + '</span><h3>' +
      h(labels[k]) + '</h3><p>' + h(descriptions[k] || '') + '</p></a>').join('') + '</div>';
}
const nameOf = (rows, id, label) => (rows || []).find(r => String(r.id) === String(id))?.[label] || '#' + id;
export function listView(kind, rows, user, refs, filter = '') {
  const edit = canEdit(kind,user);
  const q = filter.trim().toLowerCase();
  const shown = rows.filter(r => !q || JSON.stringify(r).toLowerCase().includes(q));
  if (!shown.length) return '<div class="empty"><h2>No results</h2><p>' +
    (q ? 'Try a different search.' : 'There are no records to display yet.') + '</p></div>';
  if (kind === 'applications') {
    return '<div class="cards">' + shown.map(r => '<article class="card"><div class="card-top"><h3>' +
      h(r.full_name) + '</h3>' + badge(r.verification_status) + '</div><p>' + h(r.email) +
      '</p><div class="actions">' + button('Review application','review-application',r.id) + '</div></article>').join('') + '</div>';
  }
  if (['places','tours','packages','guides'].includes(kind)) {
    return '<div class="cards">' + shown.map(r => {
      const title = r.name || r.title || r.full_name || 'Record #' + r.id;
      const sub = kind === 'places' ? [r.city,r.country].filter(Boolean).join(', ') :
        kind === 'packages' ? r.price_per_person + ' ' + r.currency + ' / person · ' + r.duration_minutes + ' min' :
        kind === 'guides' ? 'Guide profile #' + r.id : 'Tour plan #' + r.id;
      const text = r.description || r.professional_details || '';
      return '<article class="card"><div class="card-top"><span class="stat-icon">' + icon(kind) + '</span>' +
        (kind === 'packages' ? badge(Number(r.is_active) ? 'active':'inactive') : kind === 'guides' ? badge(r.verification_status) + ' ' + badge(Number(r.is_active) ? 'active':'inactive') : '') +
        '</div><h3 style="margin-top:13px">' + h(title) + '</h3><p><strong>' + h(sub) + '</strong></p><p>' +
        h(text.length > 145 ? text.slice(0,145) + '…' : text) + '</p><div class="actions">' +
        button('Details','detail',r.id) + (edit ? button('Edit','edit',r.id) + button('Delete','delete',r.id,'small danger') : '') +
        (kind === 'packages' && user?.role === 'customer' && r.is_active ? button('Book','book',r.id,'small primary') : '') +
        '</div></article>';
    }).join('') + '</div>';
  }
  let columns, cells;
  if (kind === 'schedules' || kind === 'assigned') {
    columns = kind === 'schedules' && staff(user) ? ['Package','Departure (UTC)','Availability','Status','Assigned guides','Actions'] :
      ['Package','Departure (UTC)','Availability','Status','Actions'];
    cells = r => [h(nameOf(refs.packages,r.package_id,'title')), h(dateLabel(r.starts_at)),
      h((r.available_seats ?? '—') + ' / ' + r.capacity), badge(r.status),
      ...(kind === 'schedules' && staff(user) ? [(r.guides || []).map(g =>
        '<div>' + h(g.full_name) + ' ' + badge(g.verification_status) + (!Number(g.is_active) ? ' ' + badge('inactive') : '') + (g.verification_status !== 'approved' || !Number(g.is_active) ? '<br><small>Needs attention</small>' : '') + '</div>').join('') || '—'] : []),
      '<div class="actions">' + button('Details','detail',r.id) +
      (edit ? button('Edit','edit',r.id) + button('Assign','assign',r.id) + button('Unassign','unassign',r.id) + button('Delete','delete',r.id,'small danger') : '') +
      (kind === 'assigned' || staff(user) ? button('Participants','participants',r.id) : '') +
      (user?.role === 'customer' ? button('Book','book-schedule',r.id,'small primary') : '') + '</div>'];
  } else if (kind === 'bookings') {
    columns = ['Booking','Schedule','Participants','Status','Actions'];
    cells = r => ['#' + h(r.id) + (staff(user) ? '<br><small>Customer #' + h(r.user_id) + '</small>' : ''),
      '#' + h(r.schedule_id), h((r.participants || []).map(p => p.full_name).join(', ')), badge(r.status),
      '<div class="actions">' + button('Details','detail',r.id) +
      (r.status === 'pending' || (staff(user) && r.status === 'confirmed') ? button('Edit people','edit-people',r.id) : '') +
      (staff(user) && r.status === 'pending' ? button('Confirm','status-confirmed',r.id) + button('Reject','status-rejected',r.id) : '') +
      (['pending','confirmed'].includes(r.status) ? button('Cancel','status-cancelled',r.id,'small danger') : '') + '</div>'];
  } else if (kind === 'users') {
    columns = ['Name','Email','Role','Status','Actions'];
    cells = r => [h(r.full_name),h(r.email),h(roleName(r.role)),badge(Number(r.is_active) ? 'active':'inactive'),
      '<div class="actions">' + (String(r.id) === String(user.id) ? '<span class="muted">Your account</span>' :
      button('Role','user-role',r.id) + button(r.is_active ? 'Deactivate':'Activate','user-active',r.id)) + '</div>'];
  } else return '';
  return '<div class="table-wrap"><table><thead><tr>' + columns.map(c => '<th scope="col">' + h(c) + '</th>').join('') +
    '</tr></thead><tbody>' + shown.map(r => '<tr>' + cells(r).map(c => '<td>' + c + '</td>').join('') + '</tr>').join('') +
    '</tbody></table></div>';
}
export function details(record) {
  const omit = ['password','password_hash'];
  return '<dl class="details">' + Object.entries(record).filter(([key]) => !omit.includes(key)).map(([key,value]) =>
    '<dt>' + h(titleCase(key)) + '</dt><dd>' + h(Array.isArray(value) ? value.map(v => typeof v === 'object' ? v.full_name || v.id : v).join(', ') :
      typeof value === 'boolean' ? (value ? 'Yes':'No') : value ?? '—') + '</dd>').join('') + '</dl>';
}

export function applicationView(a) {
  const messages = {
    pending:'Your application is awaiting administrator review. Guide operations become available after approval.',
    approved:'Your application is approved. You can access your guide workspace.',
    rejected:'Your application was rejected. Update the details and submit it for another review.',
    suspended:'Your guide access is suspended. Contact an administrator for assistance.'
  };
  const editable = ['pending','rejected'].includes(a.verification_status);
  return heading('application') + '<section class="panel"><div class="section-head"><h2>Application status</h2>' +
    badge(a.verification_status) + '</div><p>' + h(messages[a.verification_status]) + '</p>' +
    (a.admin_remarks ? '<p><strong>Administrator remarks</strong><br>' + h(a.admin_remarks) + '</p>' : '') +
    details({phone_number:a.phone_number,address:a.address,qualifications:a.qualifications,
      experience_years:a.experience_years,languages_spoken:a.languages_spoken,professional_biography:a.professional_details}) +
    '<div class="actions" style="margin-top:18px">' + (editable ? button('Edit application','application-edit','','primary') : '') +
    button('Refresh status','application-refresh') + '</div></section>';
}

export function managerDashboard(overview) {
  const metrics = [
    ['Destinations','destinations','places'], ['Tour packages','packages','packages'],
    ['Upcoming schedules','upcoming_schedules','schedules'], ['Active schedules','active_schedules','schedules'],
    ['Approved active guides','approved_active_guides','guides'], ['Total bookings','bookings','bookings'],
    ['Pending bookings','pending_bookings','bookings'], ['Confirmed bookings','confirmed_bookings','bookings'],
    ['Reserved participants','reserved_participants','bookings']
  ];
  return '<section class="hero"><div class="hero-content"><div class="eyebrow">Manager workspace</div>' +
    '<h1>Plan the next departure</h1><p>Coordinate packages, schedules and guides for every journey.</p>' +
    '<a class="button" href="#schedules">View schedules ' + icon('arrow') + '</a></div></section>' +
    '<div class="section-head"><h2>Workspace overview</h2><span class="muted">Live from the API</span></div>' +
    '<div class="stats">' + metrics.map(([label,key,target]) =>
      '<a class="stat quick-link" href="#' + target + '"><span class="stat-icon">' + icon(target) +
      '</span><span><strong>' + h(overview[key]) + '</strong><small>' + h(label) + '</small></span></a>').join('') + '</div>' +
    (overview.guide_attention ? '<div class="panel"><strong>Guide assignments need attention</strong><p>' +
      h(overview.guide_attention) + ' upcoming or ongoing assignments have an unavailable guide. ' +
      '<a href="#schedules">Review schedules</a>.</p></div>' : '') +
    '<div class="section-head"><h2>Quick access</h2></div><div class="cards">' +
    navigation({role:'manager'}).filter(k => !['dashboard','profile'].includes(k)).map(k =>
      '<a class="card quick-link" href="#' + k + '"><span class="stat-icon">' + icon(k) +
      '</span><h3>' + h(labels[k]) + '</h3><p>' + h(descriptions[k]) + '</p></a>').join('') + '</div>';
}
