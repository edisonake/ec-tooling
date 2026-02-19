#!/bin/bash

# ==============================================================================
# Bulk Pull Request Creator
#
# Description:
#   This script automates the creation of multiple GitHub pull requests. It reads
#   a list of branch names from a specified file and uses the GitHub CLI ('gh')
#   to create a pull request for each branch against a designated base branch.
#
# Dependencies:
#   - GitHub CLI (gh): Must be installed and authenticated.
#
# Usage:
#   1. Make the script executable:
#      chmod +x bulk_pull_requests.sh
#   2. Run the script from the root of your Git repository:
#      ./bulk_pull_requests.sh <file_with_branch_names> <version_number>
#
# Arguments:
#   - <file_with_branch_names>: A text file where each line is a branch name.
#   - <version_number>: A version string to be included in the PR title.
#
# Example:
#   ./bulk_pull_requests.sh my_branches.txt "v1.2.3"
#
# ==============================================================================

# --- Configuration ---
# The branch you want to merge into (e.g., "main", "master", "develop")
BASE_BRANCH="master"

# --- Script Start ---

# Ensure correct arguments are provided
if [ "$#" -ne 2 ]; then
    echo "Usage: $0 <file_with_branch_names> <version_number>"
    exit 1
fi

# Check for dependencies
if ! command -v gh &> /dev/null; then
    echo "Error: GitHub CLI 'gh' is not installed. Please install it to continue."
    exit 1
fi

# Check if the script is run from within a Git repository
if ! git rev-parse --is-inside-work-tree &> /dev/null; then
    echo "Error: This script must be run from within a Git repository."
    exit 1
fi

# Define input arguments
BRANCH_FILE="$1"
VERSION="$2"
LOG_FILE="bulk_pr_log_$(date +%Y%m%d_%H%M%S).txt"

# Check if the branches file exists
if [ ! -f "$BRANCH_FILE" ]; then
    echo "Error: File '$BRANCH_FILE' not found!"
    exit 1
fi

echo "Starting bulk pull request creation..."
echo "Log file will be saved to: $LOG_FILE"
echo "-------------------------------------" | tee -a "$LOG_FILE"
echo "Starting PR creation at $(date)" | tee -a "$LOG_FILE"

# Fetch latest branch info from remote
echo "Fetching latest from remote..."
git fetch --prune

# Read and process each branch from the file
while IFS= read -r branch || [[ -n "$branch" ]]; do
    # Skip empty lines
    [[ -z "$branch" ]] && continue

    # Trim whitespace
    branch=$(echo "$branch" | xargs)

    # Create the pull request title with version prefix
    PR_TITLE="Release $VERSION - $branch"

    echo "Processing branch: $branch"
    echo "  - Creating PR with title: '$PR_TITLE'"

    # Create pull request using GitHub CLI
    # The output (URL of the PR) will be printed to the console and log
    if gh pr create --base "$BASE_BRANCH" --head "$branch" --title "$PR_TITLE" --body "Automated PR for branch: $branch" >> "$LOG_FILE" 2>&1; then
        echo "  - Successfully created PR for branch: $branch"
    else
        echo "  - FAILED to create PR for branch: $branch. See log for details."
        echo "Failed to create PR for branch: $branch" >> "$LOG_FILE"
    fi

done < "$BRANCH_FILE"

echo "-------------------------------------" | tee -a "$LOG_FILE"
echo "PR creation completed at $(date)" | tee -a "$LOG_FILE"
echo "Bulk pull request creation finished. Check '$LOG_FILE' for details."
