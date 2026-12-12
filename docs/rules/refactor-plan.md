# Refactor plan: applying the rules to the current code

> Status: draft for review. Steps 3 to 9 are done.

## Where the code is today

| Rule | Today |
|---|---|
| Thin controllers + services | No `app/Services`; logic is in the controllers |
| FormRequests | Validation is inside the controllers |
| API Resources | Arrays built with `map()` in the controllers |
| One resource, one controller | Four single-action API controllers |
| Confirm dialog | Browser `confirm()` on Employees, Devices and Office Wi-Fi |
| Shared table / pagination / search | Repeated on each page |

## Order of work

Each step is small enough to review and deploy on its own. Behaviour must not change.

### Step 3: Agent API (done)

| Now | After |
|---|---|
| `Api\CheckInController`, `Api\HeartbeatController` | `Api\AttendanceController@checkIn`, `@heartbeat` + `AttendanceService` |
| `Api\AgentNetworkController`, `Api\AgentErrorController` | `Api\AgentController@networks`, `@error` + `AgentService` |
| Inline validation | `Api\CheckInRequest`, `HeartbeatRequest`, `AgentErrorRequest` |
| Office network lookup written twice | `OfficeNetwork` scope |

URLs and JSON fields stay exactly the same, so installed laptops keep working.

### Step 4: Employees (done)

`EmployeeService`, `StoreEmployeeRequest`, `UpdateEmployeeRequest`, `EmployeeResource`,
`pages/admin/employees/components/EmployeeTable.vue`.

### Step 5: Devices (done)

`DeviceService` (including enrollment), requests, `DeviceResource`.

### Step 6: Office Wi-Fi (done)

`OfficeNetworkService`, requests, `OfficeNetworkResource`. Split the large page into table and form.

### Step 7: Attendance (done)

`AttendanceService` (admin add and edit), requests, `AttendanceResource`.

### Step 8: Logs and dashboards (done)

`CheckInLogService`, `DashboardService`.

### Step 9: Shared frontend components (done)

`ConfirmDialog`, `DataTable`, `Pagination`, `PageHeader`; used on every list page and both dashboards.
`SearchInput` was left out: only Employees has a search box, so it stays on that page until a second one needs it.

### Last step: enrollment, docs and home (done)

`EnrollController` → `EnrollService` + `ExchangeEnrollmentRequest`; `DocsController` → `DeviceService::getOwnListings` +
`OwnDeviceResource`; the home closure → `HomeController`. URLs and JSON are unchanged. The Auth and Settings controllers
come from the Laravel starter kit and were left as they are. `OfficeInfo::resolve()` gives the shared office hours, grace
and enroll TTL props to Home, Docs and Devices, so controllers do not read config themselves.

## Checklist for each step

- [ ] Controller methods only call a service
- [ ] Validation is in a FormRequest
- [ ] Output goes through a Resource
- [ ] Method names match the table in [backend.md](backend.md)
- [ ] Pint and Prettier run
- [ ] Agent API unchanged (or `docs/API.md` updated)
