# EC WordPress "Built Branch" Deployment Workflow

## Overview

This GitHub Actions workflow automates the process of creating a production-ready "built branch" for a WordPress project. It's inspired by the build and deployment strategy used by platforms like [WP VIP](https://docs.wpvip.com/code-deployment/default-deployment/build-and-deploy/).

The workflow takes your source code, installs all PHP and Node.js dependencies, builds your theme assets, and commits the result to a separate branch (e.g., `main-built` or `develop-built`). This new branch contains everything needed to run the site, including the `vendor` and `node_modules` directories, making it perfect for simple, fast deployments.

### Why use this approach?

*   **Clean Production Environment:** You don't need to run `composer` or `npm` on your live server.
*   **Fast Deployments:** Deployments can be as simple as a `git pull` from the built branch.
*   **Reliable Builds:** The build process is consistent and automated, reducing the risk of human error.
*   **Simplified Rollbacks:** You can easily revert to a previous commit on the built branch.

## How it Works

1.  **Trigger:** The workflow runs on a `push` to the `main` or `develop` branches.
2.  **Checkout:** It checks out your repository's code.
3.  **Build Theme:** It installs Node.js dependencies and runs the `npm run build` command for your theme. This can be updated to include more themes.
4.  **Install Plugins:** It installs Composer dependencies (your WordPress plugins).
5.  **Prepare Build:** It copies all necessary files to a temporary directory, excluding development files like `.git`, `node_modules`, etc.
6.  **Deploy to Branch:** It pushes the clean build to the corresponding `-built` branch (e.g., `main` -> `main-built`), replacing its contents entirely while preserving the branch history.

## Setup Guide

1.  **Add the Workflow File:**
    *   Copy the `ec-wordpress-deploy.yml` file into the `.github/workflows/` directory of your repository.

2.  **Customize Workflow Parameters:**
    *   Open `.github/workflows/ec-wordpress-deploy.yml` and edit the following placeholders:
    *   **`themes/<your-theme>`:** Change this to the path of your WordPress theme (you can update the steps to do this for more than one theme).
    *   **`node-version`:** Adjust the Node.js version to match your theme's requirements.
    *   **`php-version`:** Adjust the PHP version to match your hosting environment.
    *   **`branches`:** Change `main` and `develop` if you use different branch names.

## Recommended Project Configuration

For this workflow to function correctly, your project should follow modern WordPress development practices.

### `composer.json` for Plugin Management

Manage your plugins using Composer and a repository like [wpackagist.org](https://wpackagist.org). This allows the workflow to install plugins during the build process.

**Example `composer.json`:**

```json
{
  "require": {
    "composer/installers": "^2.2",
    "wpackagist-plugin/wordpress-seo": "*",
    "wpackagist-plugin/advanced-custom-fields": "*"
  },
  "extra": {
    "installer-paths": {
      "plugins/{$name}/": ["type:wordpress-plugin"]
    }
  },
  "repositories": [
    {
      "type": "composer",
      "url": "https://wpackagist.org"
    }
  ]
}
```

### `.gitignore`

Your `.gitignore` file should prevent build artifacts and dependencies from being committed to your source branch. The workflow will add them to the `-built` branch.

**Example `.gitignore`:**

```
# Dependencies
/node_modules
/vendor

# WordPress Plugins installed via Composer
/plugins/*
!/plugins/your-custom-plugin/


# IDE / Editor folders
.idea/
.vscode/

# Log files
*.log
```

## Deployment

Once the workflow has run, you will have a branch like `main-built` in your repository. You can now configure your deployment process to pull from this branch.
