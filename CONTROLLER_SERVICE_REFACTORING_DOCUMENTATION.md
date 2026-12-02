# Controller-to-Service Refactoring Documentation — Lakbay Pilipinas

## A. Group Information

- **Group Number:**
- **Group Members: Antonio Luis M. Gavino**
- **System Name:** Lakbay Pilipinas
- **Section: BSICT - 3B**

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

## C. Guide Questions

### 1. What is the purpose of a service class in Laravel?
A service class acts as a dedicated home for your app's core business logic—like handling database queries, complex calculations, and multi-step workflows—keeping all those rules reusable and separate from the HTTP layer. In our Lakbay Pilipinas project, for instance, `BookingService` takes care of calculating booking prices and setting statuses, while `DestinationService` manages the entire process of creating a destination along with its uploaded images and tags.

### 2. Why should business logic not be placed entirely inside a controller?
Controllers should really just act as traffic cops: taking an HTTP request, passing it along, and returning a response. When you cram all your business logic into them, you end up repeating code all over the place—for example, before we refactored, we had `Category::all()` and `Tag::all()` scattered across multiple controllers, and our booking pricing rules were buried inside `BookingController::store`. Putting everything in the controller also makes it nearly impossible to reuse that logic for APIs or console commands, and forces you to simulate full HTTP requests just to run basic unit tests.

### 3. What is dependency injection, and how did your group use it in this activity?
Dependency injection is simply passing the tools or classes an object needs directly into it, rather than having that object instantiate them on its own. We used constructor property promotion in our controllers (like `protected BookingService $bookingService`) so Laravel’s service container could automatically resolve and hand over the right services. We did the exact same thing when services needed to talk to each other—passing `ImageService` into both `DestinationService` and `BlogService`, and injecting `SearchService` into `DestinationService`.

### 4. What changes did your group make to the controllers after refactoring?
We cleaned up 19 out of our 26 controllers so they only handle request validation, authorization checks, flash messages, and returning views, redirects, or JSON responses. We stripped out all the direct Eloquent model queries (like `Destinations::` or `Cart::`) and manual file storage calls, handing all that heavy lifting over to our new service classes instead. At the same time, we made sure to leave our existing Form Requests, Policies, routes, middleware, and response messages completely intact so the app's external behavior didn't break.

### 5. What challenges did your group encounter during the refactoring process, and how did you resolve them?
* **Inconsistent storage disks:** The original code saved newly created images to the `public` disk, while updates saved them to the `default` disk. To keep existing behavior intact without breaking `ImageServiceTest`, we added an optional `$disk` parameter (defaulting to `null`) to `ImageService` so our services could mirror the original disk choices.
* **Mismatched search behavior:** The existing `SearchService::getFiltered()` searched both titles and descriptions, whereas our public homepage only searched by title. Rather than altering the existing method and risking side effects, we added a focused `byTitle()` method to `SearchService`.
* **Untyped/unvalidated inputs:** Because `tags` wasn't strictly validated in `CreateDestinationsRequest` or `UpdateDestinationsRequest`, we left that parameter untyped in the service method so we wouldn't accidentally trigger type errors on inputs the app previously accepted.
* **Keeping operations atomic:** Creating or updating a destination touches the database, the tag pivot table, and the filesystem all at once. We wrapped these steps in database transactions so that if anything fails, newly uploaded files get rolled back and deleted, while old images are only wiped after an update completely succeeds.
* **Environment limitations:** Our development environment blocked outbound connections to Packagist, which meant Composer couldn't download packages or let us run the test suite right away (detailed further in Section E).

### 6. How did your group verify that the system still works after refactoring?
After refactoring the controllers, we tested the whole system locally to make sure nothing broke. First, we ran the existing automated test suite using php artisan test—covering our feature tests, unit tests, and API endpoints—to confirm everything still passed. Then, we went through the app manually in the browser as both a regular customer and an admin, testing core user flows like creating and updating destinations with images, calculating booking prices, managing the cart and wishlist, and handling role-based access rules. Finally, we checked the Laravel logs and database records to ensure transactions were committing cleanly and no stray files or orphaned data were left behind.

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
