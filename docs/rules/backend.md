# Backend rules (Laravel)

These rules apply to all PHP code in this project: the admin pages (Inertia) and the laptop agent API.

> Status: draft for review. The existing code does not follow all of them yet; see [refactor-plan.md](refactor-plan.md).

## Request flow

```
Route
 → Middleware        who is calling (admin session, or device token) and rate limit
 → FormRequest       validates what was sent
 → Controller        calls ONE service method
 → Service           all business logic, queries and transactions
 → Model scopes      reusable query pieces
 → API Resource      shapes the data that leaves the app
 → Inertia page (admin)  or  JSON (agent)
```

## 1. Controllers stay thin

A controller method does three things: take the request, call one service method, return the result.
No queries, filtering, sorting, pagination or business `if`s.

```php
public function store(StoreEmployeeRequest $request): RedirectResponse
{
    $employee = $this->employees->createItem($request->validated(), $request->user());

    return to_route('admin.employees.index')->with('success', "Employee {$employee->name} added.");
}
```

## 2. Business logic lives in services

- One service per resource: `app/Services/EmployeeService.php`, `AttendanceService.php`, and so on.
- Services receive **validated data and the acting user or device**. They never read `request()` or `Auth::user()`.
- Writing to more than one table goes inside `DB::transaction()`.

```php
public function createItem(array $data, User $actor): User
```

## 3. Validation goes in a FormRequest

- Location: `app/Http/Requests/Admin/` and `app/Http/Requests/Api/`.
- Names: `Store<Name>Request`, `Update<Name>Request`.
- Validate what a user types or picks. Custom error messages go in `messages()`.
- No `$request->validate()` inside controllers.

## 4. Reusable queries are model scopes

```php
Attendance::forMonth($month)->forUser($userId)->get();
OfficeNetwork::active()->office()->matching($ssid, $bssid)->first();
```

If the same `where` chain appears twice, make it a scope.

## 5. Output goes through an API Resource

- Location: `app/Http/Resources/`, e.g. `EmployeeResource`, `AttendanceResource`.
- Lists use a `ResourceCollection` class, e.g. `EmployeeCollection`.
- Use it for Inertia props too, instead of building arrays with `map()` in the controller.
- Return **only the fields the page or the agent actually reads**.
- Format dates and times (office timezone) inside the resource, in one place.

## 6. Same name for the same job

| Job | Controller method | Service method |
|---|---|---|
| List | `index` | `getListings(array $filters)` |
| One record | `show` / `edit` | `getItem($model)` |
| Create | `store` | `createItem(array $data, User $actor)` |
| Update | `update` | `updateItem($model, array $data, User $actor)` |
| Delete | `destroy` | `deleteItem($model, User $actor)` |
| Restore | `restore` | `restoreItem($model, User $actor)` |

- The class already names the module: `EmployeeService::deleteItem()`, not `deleteEmployee()`.
- Child actions are verb + child: `generateInstallCommand`, `checkIn`, `heartbeat`.
- Boolean methods start with `is`, `has` or `can`.

## 7. One resource, one controller

A child action belongs on its parent's controller. Do not create a new controller class for each action.

```
Admin\DeviceController     index, store, update, destroy, enrollment
Api\AttendanceController   checkIn, heartbeat
Api\AgentController        networks, error
```

## 8. Deletes are soft deletes

- Employees, devices and office Wi-Fi networks use `SoftDeletes` and have a `restore` action.
- Deleting must never remove attendance history.

## 9. Security

- Every check is enforced on the server. Hiding a button is not security.
- Admin routes sit behind `auth` + `EnsureUserIsAdmin`.
- Agent routes sit behind the throttle first, then `AuthenticateDevice`.
- Anything the laptop sends can be faked: the server decides the time, the date and whether the Wi-Fi counts.
- Never store plain tokens (hash only), and never write passwords or tokens to logs.

## 10. Agent API contract

Installed laptops cannot be updated automatically, so existing endpoints must keep working.

- **Do not rename** existing URLs or JSON fields (`message`, `result`, `receipt`, `checked_in_today`, `office`, `home`).
- Adding a new field is fine. Removing or renaming one is not.
- New endpoints use this shape:

```json
{ "data": { } }
{ "message": "..." , "errors": { } }
```

- A breaking change goes under a new `/api/v1/...` route and the old one stays until every laptop is reinstalled.
- Update [../API.md](../API.md) whenever an endpoint changes.

## 11. Settings

- Office rules (hours, grace, early minutes, timezone) live in `config/attendance.php`.
- Use `config()` in code, never `env()` outside config files.
- Store times in UTC; convert to the office timezone only for rules and display.

## 12. Database

- Every schema change is a new migration. Never edit one that has already run on the live server.
- Use `dateTime` for event times (not `timestamp`, which some MySQL setups auto-update).
- Never run `migrate:fresh`, `db:wipe` or `db:seed` on the live server.

## 13. Style and tests

- Run `vendor/bin/pint --dirty` after changing PHP.
- Type hints and return types on every method.
- Every new rule or endpoint gets a feature test. Never run tests against a real database.
