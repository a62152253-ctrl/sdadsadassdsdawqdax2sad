from playwright.sync_api import sync_playwright
import sys
import os
import random

def run_verification(page):
    print("Navigating to /register clean URL...")
    page.goto("http://localhost:8000/register")
    page.wait_for_timeout(1000)

    # Register a new random user
    username = f"saas_user_{random.randint(100000, 999999)}"
    print(f"Registering username: {username}")

    page.get_by_label("Login").fill(username)
    page.wait_for_timeout(500)

    password_input = page.get_by_label("Hasło", exact=True)
    password_input.fill("saasPassword123!")
    page.wait_for_timeout(500)

    confirm_input = page.get_by_label("Potwierdź hasło")
    confirm_input.fill("saasPassword123!")
    page.wait_for_timeout(1000)

    # Submit registration form
    page.get_by_role("button", name="Zarejestruj się").click()
    page.wait_for_timeout(2000)

    print("Current URL after registration (should show recovery code):", page.url)

    # Save registration screenshot with recovery code
    os.makedirs("verification_media", exist_ok=True)
    page.screenshot(path="verification_media/registration_recovery.png")
    page.wait_for_timeout(1000)

    # Click the transition button to go to dashboard
    page.get_by_text("Przejdź do Dashboardu").click()
    page.wait_for_timeout(2000)
    print("Current URL at dashboard:", page.url)
    page.screenshot(path="verification_media/dashboard_initial.png")

    # Click to open new note
    print("Opening new note page...")
    page.get_by_text("Utwórz nową notatkę").click()
    page.wait_for_timeout(2500)
    print("Current URL at editor:", page.url)

    # Fill in title and description
    title_input = page.locator("#titleInput")
    title_input.fill("Moj Pierwszy SaaS Note!")
    page.wait_for_timeout(1000)

    desc_input = page.locator("#descriptionInput")
    desc_input.fill("To jest genialnie zorganizowany edytor notatek.")
    page.wait_for_timeout(1000)

    # Enter some text in the first block
    first_block = page.locator(".block-content").first
    first_block.click()
    page.wait_for_timeout(500)
    page.keyboard.type("Pierwsza linia nowoczesnego edytora blokowego.")
    page.wait_for_timeout(1000)

    # Select another color theme (green)
    print("Choosing green color theme...")
    page.locator("#themeGreen").click()
    page.wait_for_timeout(1500)

    # Toggle Pinned
    print("Pinning note...")
    page.locator("#pinBtn").click()
    page.wait_for_timeout(1500)

    # Take screenshot of the new note editor UI
    page.screenshot(path="verification_media/editor_ui.png")
    page.wait_for_timeout(1000)

    # Exit note
    print("Exiting note back to dashboard...")
    page.locator("#exitNoteBtn").click()
    page.wait_for_timeout(2000)

    print("Current URL at exit:", page.url)
    # Verify we are on dashboard and note is visible
    page.screenshot(path="verification_media/dashboard_final.png")
    page.wait_for_timeout(1000)

if __name__ == "__main__":
    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)
        # Record video
        context = browser.new_context(
            record_video_dir="verification_media/videos"
        )
        page = context.new_page()
        try:
            run_verification(page)
        except Exception as e:
            print("ERROR occurred:", e)
            page.screenshot(path="verification_media/error.png")
        finally:
            context.close()
            browser.close()
