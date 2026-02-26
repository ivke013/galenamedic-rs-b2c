# Reviews Module

Product reviews (ratings 1–5 and text) with multi-store support, moderation, aggregates, and SEO JSON-LD.

## Features

- **Multi-store**: All data is scoped by `store_id`. Front shows only reviews for the current store.
- **Moderation**: New reviews are `pending`; admin can approve or reject. Only approved reviews appear on the product page and in aggregates.
- **Aggregates**: Table `product_review_aggregates` stores per-store, per-product counts and average rating. Recalculated automatically on approve/reject/delete/restore.
- **Guest and registered users**: Guests submit with name and email; registered users are linked by `user_id`. One review per user per product per store (enforced in validation).
- **Verified purchase**: Optional badge when the reviewer has purchased the product (flag set at submit or by integration with Orders).
- **Helpful votes**: Users can mark reviews as helpful or not helpful (one vote per user or IP per review).
- **SEO**: Product page JSON-LD includes `aggregateRating` and `review` when there are approved reviews.

## Structure

- **Database**: `product_reviews`, `product_review_photos`, `product_review_votes`, `product_review_reports`, `product_review_aggregates`, `review_invitations`
- **Models**: `ProductReview`, `ProductReviewAggregate`, `ProductReviewPhoto`, `ProductReviewVote`, `ProductReviewReport`, `ReviewInvitation`
- **Services**: `ReviewService` (create, approve, reject, recalcAggregate)
- **Repository**: `ProductReviewRepository` (list for product, aggregate, schema, admin filters)
- **Observer**: `ProductReviewObserver` triggers aggregate recalc on status change, soft delete, restore

## Configuration

In `config/reviews.php` (or `.env`):

- **submit_rate_limit**: Rate limit for submitting a review (e.g. `5,10` = 5 attempts per 10 minutes per IP). Set via `REVIEWS_SUBMIT_RATE_LIMIT`.
- **body_min_length** / **body_max_length**: Validation limits for review body.
- **schema_reviews_max**: Max number of reviews included in JSON-LD on the product page.
- **invitation_email_delay_days**: Days after order delivery before sending the review invitation email (default: 7). Set via `REVIEWS_INVITATION_EMAIL_DELAY_DAYS`.
- **invitation_token_ttl_days**: Token validity in days for the “Leave review” link (default: 14). Set via `REVIEWS_INVITATION_TOKEN_TTL_DAYS`.

## Review invitation emails (verified purchase)

After an order is marked as **delivered**, one invitation record is created per order item (per product). A transactional email is sent **X days later** (config: `invitation_email_delay_days`, default 7) with a one-time link to leave a review. The submitted review is stored with `is_verified_purchase = true`.

- **Flow**: Order status → `delivered` triggers `OrderStatusChanged`; the Reviews listener creates rows in `review_invitations`. A scheduled command `reviews:send-due-invitations` runs daily and queues `SendReviewInvitationEmail` for invitations where `deliverable_at + delay_days <= today`. The customer opens the link, submits rating/title/body; `ReviewService::createReview` is used with `is_verified_purchase => true`; the invitation is marked `used_at`.
- **Config**: See `REVIEWS_INVITATION_EMAIL_DELAY_DAYS` and `REVIEWS_INVITATION_TOKEN_TTL_DAYS` above. Ensure the scheduler runs (e.g. cron: `* * * * * php artisan schedule:run`) so that `reviews:send-due-invitations` runs daily.
- **Testing**: (1) In admin, set an order status to **delivered**. (2) For quick tests, set `REVIEWS_INVITATION_EMAIL_DELAY_DAYS=0` and run `php artisan reviews:send-due-invitations`. (3) Use the link from the email (or from `review_invitations` + a valid token) to open the “Leave review” page and submit. (4) Confirm the new review has `is_verified_purchase = true` and the invitation has `used_at` set. Admin **Review invitations** (Catalog → Review invitations) lists all invitations and allows one-time resend.

## Usage

### Front (product page)

- Section “Recenzije” appears after Q&A: summary (stars, count, histogram), paginated list, and submit form.
- Submit: `POST /product-reviews` with `product_id`, `store_id`, `rating`, `body`, and for guests `guest_name`, `guest_email`. Honeypot field `website_url` must be empty.
- Vote: `POST /product-reviews/{id}/vote` with `vote=helpful` or `vote=not_helpful`.

### Admin

- **Recenzije** in Catalog menu: list with filters (store, product, status, rating, verified, date). Actions: Show, Approve, Reject. Bulk approve/reject supported.
- **Review invitations** in Catalog menu: list of sent/pending/used/expired invitations; optional resend (once per invitation).
- Approve/reject actions are logged (activity log when available).

## Aggregate recalc

- **When**: After approve or reject (in `ReviewService`), and on review `updated` (status change), `deleted` (soft), or `restored` (in `ProductReviewObserver`).
- **What**: For the given `store_id` and `product_id`, counts approved reviews (excluding soft-deleted), computes average rating and rating_1_count … rating_5_count, and updates `product_review_aggregates`.
- **Manual**: Call `ReviewService::recalcAggregate($storeId, $productId)` if needed (e.g. after data fix).

## Tables

| Table | Purpose |
|-------|---------|
| product_reviews | Main review row (store, product, user/guest, rating, title, body, status, verified, moderation fields, ip/user_agent) |
| product_review_photos | Optional photos per review |
| product_review_votes | Helpful / not helpful votes (one per user or IP per review) |
| product_review_reports | User reports (spam, offensive, etc.) |
| product_review_aggregates | Cached counts and average rating per store+product |
| review_invitations | One row per order item when order is delivered; token and sent/used/expired state for email review links |

## Tests

Run Feature tests:

```bash
php artisan test Modules/Reviews/Tests/Feature/ReviewSubmitAndModerationTest
```

Tests cover: guest submit (pending), approve and aggregate update, store scoping, and rate limit (429 when exceeded).
