# Database Schema

This is the database schema implementation for the spec detailed in @.agent-os/specs/2025-09-29-laravel-breeze-auth/spec.md

> Created: 2025-09-29
> Version: 1.0.0

## Schema Changes

### 1. Modify Users Table

**Add password field:**
```php
// Migration: add_password_to_users_table.php
Schema::table('users', function (Blueprint $table) {
    $table->string('password')->after('email');
});
```

**Add email_verified_at field (if not present):**
```php
// Migration: add_email_verification_to_users_table.php
Schema::table('users', function (Blueprint $table) {
    $table->timestamp('email_verified_at')->nullable()->after('email');
});
```

**Add remember_token field (if not present):**
```php
// Migration: add_remember_token_to_users_table.php
Schema::table('users', function (Blueprint $table) {
    $table->rememberToken()->after('updated_at');
});
```

**Remove workos_id field:**
```php
// Migration: remove_workos_id_from_users_table.php
Schema::table('users', function (Blueprint $table) {
    $table->dropColumn('workos_id');
});
```

### 2. Create Password Reset Tokens Table

```php
// Migration: create_password_reset_tokens_table.php
Schema::create('password_reset_tokens', function (Blueprint $table) {
    $table->string('email')->primary();
    $table->string('token');
    $table->timestamp('created_at')->nullable();
});
```

### 3. Create Personal Access Tokens Table (for Sanctum)

```php
// Migration: create_personal_access_tokens_table.php
Schema::create('personal_access_tokens', function (Blueprint $table) {
    $table->id();
    $table->morphs('tokenable');
    $table->string('name');
    $table->string('token', 64)->unique();
    $table->text('abilities')->nullable();
    $table->timestamp('last_used_at')->nullable();
    $table->timestamp('expires_at')->nullable();
    $table->timestamps();
});
```

## Migrations

### Migration Execution Order

1. `add_password_to_users_table.php` - Add password field
2. `add_email_verification_to_users_table.php` - Add email verification
3. `add_remember_token_to_users_table.php` - Add remember token
4. `create_password_reset_tokens_table.php` - Password reset functionality
5. `create_personal_access_tokens_table.php` - API authentication
6. `remove_workos_id_from_users_table.php` - Remove WorkOS dependency (final step)

### Data Migration Considerations

**Password Field:**
- All existing users will need passwords set
- Consider sending password reset emails to all users
- Temporary passwords or forced password reset on first login

**Email Verification:**
- Existing users should be marked as verified: `email_verified_at = now()`
- New registrations will require email verification

**WorkOS Migration:**
- Backup existing WorkOS user data before removal
- Ensure all users have valid email addresses
- Consider graceful transition period

### Rollback Strategy

```php
// Rollback migrations in reverse order
Schema::table('users', function (Blueprint $table) {
    $table->string('workos_id')->nullable(); // Re-add if needed
    $table->dropColumn(['password', 'email_verified_at', 'remember_token']);
});

Schema::dropIfExists('password_reset_tokens');
Schema::dropIfExists('personal_access_tokens');
```

## Rationale

### Adding Password Field
- **Purpose**: Enable standard Laravel authentication with email/password
- **Security**: Will use Laravel's built-in password hashing (bcrypt/argon2)
- **Migration**: Existing users will need to set passwords via reset flow

### Email Verification System
- **Purpose**: Ensure valid email addresses for password reset functionality
- **Security**: Prevents unauthorized access to accounts with invalid emails
- **UX**: Standard Laravel email verification flow

### Remember Token
- **Purpose**: Enable "Remember Me" functionality for persistent login
- **Security**: Secure token-based session management
- **Performance**: Reduces authentication overhead for returning users

### Removing WorkOS Integration
- **Purpose**: Simplify authentication to standard Laravel system
- **Dependencies**: Eliminates external service dependency
- **Cost**: Reduces operational complexity and external API costs

### Password Reset Tokens Table
- **Purpose**: Secure password reset functionality
- **Security**: Time-limited, single-use tokens for password recovery
- **Standard**: Laravel's built-in password reset system

### Personal Access Tokens (Sanctum)
- **Purpose**: API authentication for potential future API endpoints
- **Flexibility**: Enables token-based authentication for mobile/SPA
- **Standard**: Laravel's recommended API authentication solution