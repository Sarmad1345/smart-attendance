# Refactor plan: applying the rules to the current code

> Status: draft for review. Nothing here has been done yet.

## Where the code is today

| Rule | Today |
|---|---|
| Thin controllers + services | No `app/Services`; logic is in the controllers |
| FormRequests | Validation is inside the controllers |
| API Resources | Arrays built with `map()` in the controllers |
| One resource, one controller | Four single-action API controllers |
| Soft delete | None. Deleting an employee also deletes their devices and attendance |
| Confirm dialog | Browser `confirm()` on Employees, Devices and Office Wi-Fi |
| Shared table / pagination / search | Repeated on each page |
| Test setup | No `phpunit.xml` or `tests/TestCase.php` |

## Order of work

Each step is small enough to review and deploy on its own. Behaviour must not change, except in step 2.

### Step 1: Test setup

Add `phpunit.xml` (in-memory SQLite) and `tests/TestCase.php`, so `php artisan test` is safe to run.
This comes first because it protects every later step.

### Step 2: Soft delete (fixes a data-loss risk)

- `SoftDeletes` on users, devices and office networks.
- Restore buttons in the admin pages.
- Attendance history is kept.
- A deleted employee or device can no longer log in or check in.

### Step 3: Agent API

| Now | After |
|---|---|
| `Api\CheckInController`, `Api\HeartbeatController` | `Api\AttendanceController@checkIn`, `@heartbeat` + `AttendanceService` |
| `Api\AgentNetworkController`, `Api\AgentErrorController` | `Api\AgentController@networks`, `@error` + `AgentService` |
| Inline validation | `Api\CheckInRequest`, `HeartbeatRequest`, `AgentErrorRequest` |
| Office network lookup written twice | `OfficeNetwork` scope |

URLs and JSON fields stay exactly the same, so installed laptops keep working.

### Step 4: Employees (the pattern for the rest)

`EmployeeService`, `StoreEmployeeRequest`, `UpdateEmployeeRequest`, `EmployeeResource`,
`pages/admin/employees/components/EmployeeTable.vue`.

### Step 5: Devices

`DeviceService` (including enrollment), requests, `DeviceResource`.

### Step 6: Office Wi-Fi

`OfficeNetworkService`, requests, `OfficeNetworkResource`. Split the large page into table and form.

### Step 7: Attendance

`AttendanceService` (admin add and edit), requests, `AttendanceResource`.

### Step 8: Logs and dashboards

`CheckInLogService`, `DashboardService`.

### Step 9: Shared frontend components

`ConfirmDialog`, `DataTable`, `Pagination`, `SearchInput`, `PageHeader`; use them on every list page.
`ConfirmDialog` can be done earlier, together with step 2.

## Checklist for each step

- [ ] Controller methods only call a service
- [ ] Validation is in a FormRequest
- [ ] Output goes through a Resource
- [ ] Method names match the table in [backend.md](backend.md)
- [ ] Existing tests pass; new behaviour has a test
- [ ] Pint and Prettier run
- [ ] Agent API unchanged (or `docs/API.md` updated)
