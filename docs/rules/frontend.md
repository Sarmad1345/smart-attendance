# Frontend rules (Vue + Inertia)

> Status: draft for review. The existing pages do not follow all of them yet; see [refactor-plan.md](refactor-plan.md).

The project stays on **Inertia**: Laravel controllers pass props to Vue pages. There is no separate API client
for the admin panel.

## Page flow

```
Controller → props → pages/admin/<module>/Index.vue
                       ├── components/ (shared)
                       └── useForm() → POST/PUT/DELETE → redirect back with a flash message
```

## 1. Where files go

| What | Where |
|---|---|
| Pages | `resources/js/pages/<area>/<module>/` |
| Used by one module only | `resources/js/pages/<area>/<module>/components/` |
| Used by two or more modules | `resources/js/components/` |
| Reusable logic | `resources/js/composables/` |
| Shared types | `resources/js/types/` |

Check for an existing component before writing a new one.

## 2. Every list page has the same layout

```
AppLayout
 └── Header: title, short description, primary button (top right)
 └── Filters / search
 └── Table
 └── Pagination
```

- Tables show an empty-state message when there are no rows.
- Lists are paginated on the server.
- Search waits 300 ms after typing stops.
- Filters and page number stay in the URL.

## 3. Page, table and form are separate

For a module with more than a simple table:

```
pages/admin/employees/
├── Index.vue                 filters and pagination
├── Create.vue
├── Edit.vue
└── components/
    ├── EmployeeTable.vue     table and row actions
    └── EmployeeForm.vue      shared by Create and Edit
```

Create and Edit always share one form component.

## 4. Forms

- Use Inertia's `useForm()`.
- Disable the submit button while `form.processing`.
- Show each field's error under it with `InputError`.
- The server is the real validator; do not duplicate complex rules in the browser.

## 5. Deleting

- **Always ask first, with a `ConfirmDialog` component.** Never use the browser's `confirm()`, and never delete on a single click.
- The message says what will happen and whether it can be undone.

## 6. Feedback

- Every successful action shows a flash message.
- Every button that does something invisible shows it happened (for example `CopyButton` turns into "Copied!").

## 7. Shared components to use

| Need | Component |
|---|---|
| Password field with show/hide | `PasswordInput` |
| Copy to clipboard | `CopyButton` |
| Time dropdown | `TimeSelect` |
| Select box | `NativeSelect` |
| Field error | `InputError` |
| Status labels | `StatusBadge`, `AttendanceBadge` |
| Number card | `StatCard` |
| Page title, description, top-right actions | `PageHeader` |
| Table with header, rows and empty message | `DataTable` |
| Page links under a list | `Pagination` |
| Confirm before deleting | `ConfirmDialog` |
| Buttons, inputs, dialogs | `components/ui/` |

## 8. Look

- Use the `components/ui` buttons and inputs; do not rebuild them with raw classes.
- Both light and dark themes must work.
- Icons come from `lucide-vue-next`; no pasted SVG code in pages.
- Icon-only buttons need `title` and `aria-label`.

## 9. TypeScript

- `<script setup lang="ts">` in every component.
- Type all props. Types used by more than one file go in `types/`.

## 10. Style

Run Prettier (`npm run format`) with the project's `.prettierrc`.
