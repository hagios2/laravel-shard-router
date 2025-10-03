# Contributing to Laravel Shard Router

First off, thank you for considering contributing to Laravel Shard Router! It's people like you that make this package better for everyone.

## Code of Conduct

This project and everyone participating in it is governed by our commitment to providing a welcoming and inspiring community for all. Please be respectful and constructive.

## How Can I Contribute?

### Reporting Bugs

Before creating bug reports, please check the existing issues to avoid duplicates. When you create a bug report, include as many details as possible:

- **Use a clear and descriptive title**
- **Describe the exact steps to reproduce the problem**
- **Provide specific examples**
- **Describe the behavior you observed and what you expected**
- **Include Laravel and PHP versions**
- **Include relevant configuration**

### Suggesting Enhancements

Enhancement suggestions are tracked as GitHub issues. When creating an enhancement suggestion, include:

- **Use a clear and descriptive title**
- **Provide a step-by-step description of the suggested enhancement**
- **Provide specific examples to demonstrate the steps**
- **Describe the current behavior and expected behavior**
- **Explain why this enhancement would be useful**

### Pull Requests

1. Fork the repo and create your branch from `main`
2. If you've added code that should be tested, add tests
3. If you've changed APIs, update the documentation
4. Ensure the test suite passes
5. Make sure your code follows the existing code style
6. Write a clear commit message

## Development Setup

1. Clone your fork:
```bash
git clone https://github.com/your-username/laravel-shard-router.git
cd laravel-shard-router
```

2. Install dependencies:
```bash
composer install
```

3. Run tests:
```bash
composer test
```

4. Run code formatting:
```bash
composer format
```

5. Run static analysis:
```bash
composer analyse
```

## Coding Style

This project follows the Laravel coding style standards:

- Use PHP 8.2 features where appropriate
- Follow PSR-12 coding standards
- Use type hints for all method parameters and return types
- Use strict types declaration (`declare(strict_types=1);`)
- Write clear, descriptive method and variable names
- Add PHPDoc blocks for all public methods
- Keep methods focused and single-purpose

Run Laravel Pint to automatically format your code:

```bash
./vendor/bin/pint
```

## Testing

All new features must include tests. Bug fixes should include tests that prevent regression.

```bash
# Run all tests
composer test

# Run tests with coverage
composer test-coverage
```

### Writing Tests

- Tests should be in the `tests/` directory
- Unit tests go in `tests/Unit/`
- Feature tests go in `tests/Feature/`
- Test class names should end with `Test`
- Test methods should start with `test_` or use the `@test` annotation
- Use descriptive test method names that explain what is being tested

Example:

```php
/** @test */
public function it_can_resolve_shard_from_user_id(): void
{
    // Arrange
    $userId = 123;

    // Act
    $shardId = ShardRouter::resolveShardId($userId);

    // Assert
    $this->assertNotNull($shardId);
}
```

## Documentation

- Update the README.md if you change functionality
- Add PHPDoc blocks to all new public methods
- Include examples for new features
- Update CHANGELOG.md following [Keep a Changelog](https://keepachangelog.com/) format

## Commit Messages

- Use the present tense ("Add feature" not "Added feature")
- Use the imperative mood ("Move cursor to..." not "Moves cursor to...")
- Limit the first line to 72 characters or less
- Reference issues and pull requests after the first line

Example:
```
Add hash-based sharding strategy

- Implement CRC32 hash function
- Add configuration options for hash strategy
- Include tests for hash distribution

Fixes #123
```

## Release Process

Maintainers will handle releases:

1. Update CHANGELOG.md
2. Update version in composer.json if needed
3. Create a new GitHub release
4. Tag the release following semantic versioning

## Questions?

Feel free to open an issue with your question or reach out to the maintainers.

## License

By contributing, you agree that your contributions will be licensed under the MIT License.
