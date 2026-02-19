#!/bin/bash

# ==============================================================================
# Bulk Branch Archiver & Deleter
#
# Description:
#   This script automates the cleanup of Git branches. It reads a list of branch
#   names from a file, creates an archive tag for each (e.g., 'archive/branch-name'),
#   and then deletes the branch both locally and remotely.
#
# Usage:
#   1. Make the script executable:
#      chmod +x bulk_tag_delete_branches.sh
#   2. Run the script from the root of your Git repository:
#      ./bulk_tag_delete_branches.sh <file_with_branch_names>
#
# Arguments:
#   - <file_with_branch_names>: A text file where each line is a branch name.
#
# Example:
#   ./bulk_tag_delete_branches.sh branches_to_delete.txt
#
# ==============================================================================

# --- Script Start ---

# Ensure correct arguments are provided
if [ "$#" -ne 1 ]; then
    echo "Usage: $0 <file_with_branch_names>"
    exit 1
fi

# Check if the script is run from within a Git repository
if ! git rev-parse --is-inside-work-tree &> /dev/null; then
    echo "Error: This script must be run from within a Git repository."
    exit 1
fi

# Define input arguments
BRANCH_FILE="$1"
LOG_FILE="branch_cleanup_log_$(date +%Y%m%d_%H%M%S).txt"

# Check if the branches file exists
if [ ! -f "$BRANCH_FILE" ]; then
    echo "Error: File '$BRANCH_FILE' not found!"
    exit 1
fi

# Count branches to process
BRANCH_COUNT=$(grep -cve '^\s*$' "$BRANCH_FILE")

# --- User Confirmation ---
echo "========================================================"
echo "WARNING: You are about to ARCHIVE and DELETE branches!"
echo "========================================================"
echo "Repository: $(basename "$(git rev-parse --show-toplevel)")"
echo "Branch List: $BRANCH_FILE"
echo "Total Branches: $BRANCH_COUNT"
echo ""
echo "For each branch, this script will:"
echo "  1. Create a tag 'archive/<branch-name>'"
echo "  2. Delete the LOCAL branch"
echo "  3. Delete the REMOTE branch (origin)"
echo ""
read -p "Are you sure you want to proceed? (Type 'yes' to confirm): " CONFIRM

if [ "$CONFIRM" != "yes" ]; then
    echo "Operation cancelled."
    exit 0
fi

echo "Starting branch cleanup..."
echo "Log file will be saved to: $LOG_FILE"
echo "-------------------------------------" | tee -a "$LOG_FILE"
echo "Starting cleanup at $(date)" | tee -a "$LOG_FILE"

# Fetch latest branch info from remote to ensure we have up-to-date refs
echo "Fetching latest from remote..."
git fetch --prune

# Read and process each branch from the file
while IFS= read -r branch || [[ -n "$branch" ]]; do
    # Skip empty lines
    [[ -z "$branch" ]] && continue

    # Trim whitespace
    branch=$(echo "$branch" | xargs)

    # Remove 'origin/' prefix if present, to get the clean branch name
    clean_branch="${branch#origin/}"

    echo "Processing branch: '$clean_branch'" | tee -a "$LOG_FILE"

    # 1. Archive (Tag) the branch
    # We try to tag the remote ref if it exists, otherwise the local head
    if git rev-parse --verify "origin/$clean_branch" &> /dev/null; then
        TARGET_REF="origin/$clean_branch"
    else
        TARGET_REF="$clean_branch"
    fi

    echo "  - Creating archive tag 'archive/$clean_branch' from $TARGET_REF..." | tee -a "$LOG_FILE"
    if git tag "archive/$clean_branch" "$TARGET_REF" 2>> "$LOG_FILE"; then
        echo "    Tag created successfully." | tee -a "$LOG_FILE"
        # Push the tag to remote
        git push origin "archive/$clean_branch" >> "$LOG_FILE" 2>&1
    else
        echo "    Warning: Failed to create tag (it might already exist or ref is invalid)." | tee -a "$LOG_FILE"
    fi

    # 2. Delete Local Branch
    if git branch --list "$clean_branch" | grep -q "$clean_branch"; then
        echo "  - Deleting local branch '$clean_branch'..." | tee -a "$LOG_FILE"
        git branch -D "$clean_branch" >> "$LOG_FILE" 2>&1
    else
        echo "  - Local branch '$clean_branch' not found (skipping local delete)." | tee -a "$LOG_FILE"
    fi

    # 3. Delete Remote Branch
    # We check if the remote branch exists before trying to delete it
    if git ls-remote --exit-code --heads origin "$clean_branch" &> /dev/null; then
        echo "  - Deleting remote branch 'origin/$clean_branch'..." | tee -a "$LOG_FILE"
        git push origin --delete "$clean_branch" >> "$LOG_FILE" 2>&1
    else
        echo "  - Remote branch 'origin/$clean_branch' not found (skipping remote delete)." | tee -a "$LOG_FILE"
    fi

    echo "-------------------------------------" | tee -a "$LOG_FILE"

done < "$BRANCH_FILE"

echo "Branch cleanup completed at $(date)" | tee -a "$LOG_FILE"
echo "Cleanup finished. Check '$LOG_FILE' for details."
