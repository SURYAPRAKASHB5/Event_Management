/**
 * EMS - Centralized API Helper
 * All fetch calls go through this module
 */

const BASE = '';  // Same-origin, PHP server

const API = {
  async request(endpoint, method = 'GET', body = null) {
    const options = {
      method,
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
    };
    if (body) options.body = JSON.stringify(body);

    try {
      const res = await fetch(`${BASE}${endpoint}`, options);
      const data = await res.json();
      return data;
    } catch (err) {
      console.error('API Error:', err);
      return { success: false, message: 'Network error. Please check your connection.' };
    }
  },

  // AUTH
  login: (body)    => API.request('/api/auth/login.php', 'POST', body),
  logout: ()       => API.request('/api/auth/logout.php', 'POST'),
  register: (body) => API.request('/api/auth/register.php', 'POST', body),
  session: ()      => API.request('/api/auth/session.php', 'GET'),

  // DASHBOARD
  dashboard: ()    => API.request('/api/dashboard.php', 'GET'),

  // DEPARTMENTS
  getDepartments:           ()     => API.request('/api/departments.php', 'GET'),
  createDepartment:         (body) => API.request('/api/departments.php', 'POST', body),
  updateDepartment:         (body) => API.request('/api/departments.php', 'PUT', body),
  deleteDepartment:         (id)   => API.request('/api/departments.php', 'DELETE', { id }),

  // USERS
  getUsers:    (params = '') => API.request('/api/users.php' + (params ? '?' + params : ''), 'GET'),
  createUser:  (body)        => API.request('/api/users.php', 'POST', body),
  updateUser:  (body)        => API.request('/api/users.php', 'PUT', body),
  deleteUser:  (id)          => API.request('/api/users.php', 'DELETE', { id }),

  // EVENTS
  getEvents:   (params = '') => API.request('/api/events.php' + (params ? '?' + params : ''), 'GET'),
  getEvent:    (id)          => API.request(`/api/events.php?id=${id}`, 'GET'),
  createEvent: (body)        => API.request('/api/events.php', 'POST', body),
  updateEvent: (body)        => API.request('/api/events.php', 'PUT', body),
  deleteEvent: (id)          => API.request('/api/events.php', 'DELETE', { id }),

  // REGISTRATIONS
  getRegistrations: (params = '') => API.request('/api/registrations.php' + (params ? '?' + params : ''), 'GET'),
  registerForEvent: (body)        => API.request('/api/registrations.php', 'POST', body),
  updateRegistration: (body)      => API.request('/api/registrations.php', 'PUT', body),
  cancelRegistration: (id)        => API.request('/api/registrations.php', 'DELETE', { id }),

  // REPORTS
  getReport: (type, params = '') => API.request(`/api/reports.php?type=${type}` + (params ? '&' + params : ''), 'GET'),
};

window.API = API;
