# Controller-to-Service Refactoring Documentation — Lakbay Pilipinas

## A. Group Information

- **Group Number:**
- **Group Members:**
- **System Name:** Lakbay Pilipinas
- **Section:**

---

## B. Controller Inventory

All 26 application-developed controllers in `app/Http/Controllers/` were reviewed (the abstract base `Controller.php` is excluded; it only mixes in framework traits).

| Controller Name | Corresponding Service Class | Refactored? |
|---|---|---|
| `DestinationsController` | `DestinationService` (uses existing `ImageService`), `CategoryService`, `TagService` | Yes |
| `BlogController` | `BlogService` (uses existing `ImageService`), `CategoryService` | Yes |
| `CategoriesController` | `CategoryService` | Yes |
| `TagsController` | `TagService` | Yes |
| `UsersController` | `UserService` | Yes |
| `BookingController` | `BookingService`, `DestinationService` | Yes |
| `AdminBookingController` | `BookingService` | Yes |
| `ReviewController` | `ReviewService` | Yes |
| `WishlistController` | `WishlistService` | Yes |
| `CartController` | `CartService` | Yes |
| `ContactUsController` | `ContactService` | Yes |
| `StripePaymentController` | `PaymentService` | Yes |
| `HomeController` | `DashboardService` | Yes |
| `WelcomeController` | `DestinationService`, `BlogService`, `CategoryService`, `TagService` | Yes |
| `SitemapController` | `DestinationService`, `BlogService` | Yes |
| `Packages\PostController` | `CategoryService`, `TagService` | Yes |
| `Api\DestinationApiController` | `DestinationService`, existing `SearchService` | Yes |
| `Api\CategoryApiController` | `CategoryService` | Yes |
| `Auth\RegisterController` | `UserService` (`registerCustomer`) | Yes |
| `CheckoutController` | None | No — see note 1 |
| `MailController` | None | No — see note 2 |
| `Auth\LoginController` | None | No — see note 3 |
| `Auth\ForgotPasswordController` | None | No — see note 3 |
| `Auth\ResetPasswordController` | None | No — see note 3 |
| `Auth\ConfirmPasswordController` | None | No — see note 3 |
| `Auth\VerificationController` | None | No — see note 3 |

**Why some controllers have no service**

1. **`CheckoutController`** only renders a view and validates the form. It then flashes a message and performs no database or business operation (the Stripe processing is a `TODO` in the original code). There is nothing to extract; an empty service would violate the lab rules.
2. **`MailController`** is a single-purpose demo route (admin-only) that sends one e-mail through Laravel's `Mail` facade and `EmailDemo` mailable. It has no data access or business rules.
3. **Auth controllers** (`Login`, `ForgotPassword`, `ResetPassword`, `ConfirmPassword`, `Verification`) are `laravel/ui` scaffolding built on framework traits (`AuthenticatesUsers`, `SendsPasswordResetEmails`, `ResetsPasswords`, `ConfirmsPasswords`, `VerifiesEmails`). Their work is session/guard handling, which belongs in the HTTP layer. Only user creation in `RegisterController` was business logic, and it moved to `UserService`.

---

## C. Guide Questions

**1. What is the purpose of a service class in Laravel?**
A service class holds the application's business operations (queries, creation/updating/deletion workflows, calculations, business rules) in one reusable, framework-light place. In Lakbay Pilipinas, for example, `BookingService` decides a booking's price and status and `DestinationService` handles creating a destination together with its image and tags.

**2. Why should business logic not be placed entirely inside a controller?**
Controllers should only translate HTTP into method calls and back. When logic lives in controllers it is duplicated (before the refactor, `Category::all()` and `Tag::all()` were repeated across many controllers and the price/booking rules were buried inside `BookingController::store`), hard to unit-test without making HTTP requests, and hard to reuse from the API, console, or other controllers.

**3. What is dependency injection, and how did your group use it in this activity?**
Dependency injection means a class receives the objects it needs instead of creating them itself. Controllers declare services as constructor-promoted properties (e.g. `protected BookingService $bookingService`) and Laravel's service container resolves and injects them. Services inject other services the same way: `DestinationService` and `BlogService` receive the existing `ImageService`; `DestinationService` also receives the existing `SearchService`.

**4. What changes did your group make to the controllers after refactoring?**
19 of the 26 controllers were changed. They now keep only request validation, authorization (`authorize()` / Policies / role middleware), flash messages, and the view/redirect/JSON response, and call injected services for everything else. Direct model access (`Destinations::`, `Category::`, `Cart::`, etc.) and `->store()` / `Storage` image handling were removed from them. Existing Form Requests, Policies, routes, middleware and response messages were left untouched.

**5. What challenges did your group encounter during the refactoring process, and how did you resolve them?**
- *Inconsistent storage disks.* In the original code, new images were stored on the `public` disk on create but on the default disk on update. To avoid changing behaviour, the existing `ImageService` methods gained an optional `$disk` argument (default `null` = default disk, so existing callers and `ImageServiceTest` are unaffected) and the services reproduce the original disk choices.
- *Existing services only partly fit.* `SearchService::getFiltered()` searches title **and** description, whereas the public home page searches title only. Rather than change behaviour, a small `byTitle()` method was added to `SearchService` and reused.
- *Unvalidated input.* `tags` is not validated by `CreateDestinationsRequest`/`UpdateDestinationsRequest`, so the service accepts it untyped to avoid turning previously accepted input into a type error.
- *Atomicity.* Creating/updating a destination touches the file system, the destination row and the tag pivot table. These now run in a database transaction, and a newly uploaded file is deleted if the transaction fails (the old image is deleted only after the update succeeds).
- *Test environment.* See Section E: Composer could not download dependencies in the environment where the refactoring was done.

**6. How did your group verify that the system still works after refactoring?**
In the environment where the refactoring was performed, outbound access to Packagist was blocked, so `vendor/` could not be installed and **`php artisan test` could not be run** (see Section E for exactly what was and was not verified). Verification performed there was: PHP syntax linting of every service and controller, and a scripted static check that every `$this->xService->method()` call in the controllers/services resolves to an existing method with a compatible argument count and that every `use App\…` import points at an existing file. **The group must still run the commands listed in Section E on a machine with dependencies installed** before submitting.

---

## D. Group Reflection

Separating business logic into service classes made Lakbay Pilipinas easier to read and maintain: controllers are now short and focused on HTTP concerns, while rules such as booking price calculation, "a category/tag in use cannot be deleted", one-review-per-user, and image-plus-tag persistence each live in exactly one place. Shared lookups (categories, tags, destinations) are reused instead of being re-queried in every controller, existing services (`ImageService`, `SearchService`) are now actually reused, and future changes or tests can target a service without touching routes or views.

---

## E. Implementation Summary

### Controllers reviewed
All 26 application-developed controllers (listed in Section B). Framework/package controllers were not touched. Also inspected: `app/Services`, `app/Http/Requests`, `app/Policies`, models in `app/`, `routes/web.php`, `routes/api.php`, migrations, `tests/`, `composer.json`.

### Controllers refactored (19)
`DestinationsController`, `BlogController`, `CategoriesController`, `TagsController`, `UsersController`, `BookingController`, `AdminBookingController`, `ReviewController`, `WishlistController`, `CartController`, `ContactUsController`, `StripePaymentController`, `HomeController`, `WelcomeController`, `SitemapController`, `Packages\PostController`, `Api\DestinationApiController`, `Api\CategoryApiController`, `Auth\RegisterController`.

### Controllers left as-is (7), with reasons in Section B
`CheckoutController`, `MailController`, `Auth\LoginController`, `Auth\ForgotPasswordController`, `Auth\ResetPasswordController`, `Auth\ConfirmPasswordController`, `Auth\VerificationController`.

### Services reused
- **`ImageService`** (existing) — now used by `DestinationService` and `BlogService` for all upload/delete work. Extended with an optional, backward-compatible `$disk` parameter.
- **`SearchService`** (existing) — still used by `DestinationApiController` (search) and now by `DestinationService` (API filtering and home-page title search). Added `byTitle()`.

### New service classes created (`app/Services/`)
`DestinationService`, `BlogService`, `CategoryService`, `TagService`, `UserService`, `BookingService`, `ReviewService`, `WishlistService`, `CartService`, `ContactService`, `PaymentService`, `DashboardService`.

### Business logic transferred
| Service | Logic now in the service |
|---|---|
| `DestinationService` | Create (image upload + record + tag attach, transactional, file cleanup on failure); update (image replace + tag sync, transactional); soft-delete vs. permanent delete with image removal; restore; trashed list; home-page title search; packages pagination and peso price formatting; API filtering/featured/detail loading; sitemap query |
| `BlogService` | Create/update with image handling; pagination; sitemap query |
| `CategoryService` / `TagService` | CRUD; "cannot delete while linked to a destination" rule |
| `UserService` | Customer registration (role forced to customer); profile update; role changes |
| `BookingService` | Customer booking list; booking creation with server-side status and price (numeric price × guests); cancel; admin list with status filter; status update; delete |
| `ReviewService` | Create-or-update a user's single review per destination; delete |
| `WishlistService` | Paginated wishlist; toggle; add-if-missing; remove |
| `CartService` | Remove item; empty check; clear cart |
| `ContactService` | Persist contact-form messages |
| `PaymentService` | Stripe charge (same fixed USD 100 charge as before) |
| `DashboardService` | Admin dashboard counts and recent items |

Validation (Form Requests and inline `validate()`), authorization (`authorize()`, Policies, `role` middleware, the review-delete ownership check), flash messages, redirects and JSON responses stayed in the controllers. No routes, views, migrations or database structure were changed.

### Testing performed
| Check | Result |
|---|---|
| `composer install` | **Failed** — the sandbox's egress policy blocked `repo.packagist.org` (HTTP 403 on CONNECT). `vendor/` is therefore absent. |
| `php artisan optimize:clear`, `php artisan route:list`, `php artisan test`, `./vendor/bin/phpunit` | **Not run** — they require `vendor/`. No test results exist for the refactored code. |
| `php -l` on all `app/Services/*.php` and `app/Http/Controllers/**/*.php` | Passed (no syntax errors). |
| Scripted static check of service method calls and argument counts | Passed (0 problems). |
| Scripted check that all `use App\…` imports resolve to files | Passed (0 missing). |

### Test results
No automated test result is claimed. The existing suite (`tests/Feature`, `tests/Unit`, including `ImageServiceTest`, `DestinationTest`, `BlogTest`, `CartTest`, `RbacTest`, `Api/DestinationApiTest`) must be run on a machine with dependencies installed:

```bash
composer install
php artisan optimize:clear
php artisan route:list
php artisan test
```

### Known limitations / pre-existing behaviour preserved
- Image storage disk inconsistency (create → `public`, update → default disk) existed before the refactor and was intentionally preserved; it can be unified later by passing the same disk in `DestinationService::update()` / `BlogService::update()`.
- Several controllers contain empty or stub methods in the original code (`show`, `BlogController::destroy/trashed/restore`); they were left unchanged.
- `Packages\PostController` declares its class as `Postcontroller` (original casing, preserved).
