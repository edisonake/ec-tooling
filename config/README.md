# Configuration Files

---

### `ec-magic-plus.zsh-theme`

A custom theme for Oh My Zsh.

**Installation:**

1.  **Copy the theme file** to your Oh My Zsh custom themes directory:
    ```bash
    cp ec-magic-plus.zsh-theme ~/.oh-my-zsh/custom/themes/
    ```

2.  **Set the theme** in your `~/.zshrc` file. Find the line `ZSH_THEME="..."` and change it to:
    ```
    ZSH_THEME="ec-magic-plus"
    ```

3.  **Apply the changes** by sourcing your `.zshrc` file:
    ```bash
    source ~/.zshrc
    ```

---

### `Brewfile`

A list of macOS applications and command-line tools to be installed via [Homebrew](https://brew.sh/).

**Usage:**

To install all the packages listed in the `Brewfile`, run the following command in your terminal:

```bash
brew bundle install
```
This command will automatically install all listed formulae, casks, and other dependencies.
