# EC Tooling

A collection of utilities and automation scripts for WordPress development, GitHub management, and macOS system configuration. 

### Includes:
- **WordPress WP-CLI Tools:** Custom commands for managing post taxonomies (reporting, migrating, and bulk deleting).
- **GitHub Automation:** Shell scripts for batch pull request creation and branch archiving/deletion.
- **CI/CD Workflows:** A specialized GitHub Actions workflow for creating "built branches" for WordPress deployments.
- **System Configuration:** A macOS `Brewfile` for environment setup and a custom Oh My Zsh theme.

---

## Tools & Scripts

### WordPress WP-CLI Tools

**Usage:**
Include the file in your WP-CLI execution or load it via a WordPress plugin/theme.
```bash
# Example commands:
wp ec-taxonomy-tools report post --taxonomies=category,post_tag
wp ec-taxonomy-tools migrate product --old_tax=old_cat --new_tax=new_cat
wp ec-taxonomy-tools delete --tax_name=obsolete_tax --dry-run
```

### GitHub Automation Scripts
Located in `github/shell/`.

- **`bulk_pull_requests.sh`**: Creates PRs for a list of branches using the GitHub CLI.
  ```bash
  ./github/shell/bulk_pull_requests.sh <branches_file> <version_tag>
  ```
- **`bulk_tag_delete_branches.sh`**: Archives (tags) and deletes branches locally and remotely.
  ```bash
  ./github/shell/bulk_tag_delete_branches.sh <branches_file>
  ```

### WordPress Deployment Workflow
The `github/workflows/ec-wordpress-deploy.yml` automates the creation of a production-ready "built branch" (e.g., `main-built`). This branch includes all dependencies (`vendor`, `node_modules` artifacts) while excluding development source files.

Refer to [github/workflows/README.md](github/workflows/README.md) for a detailed setup guide.

