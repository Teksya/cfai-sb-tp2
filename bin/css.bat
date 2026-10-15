@echo off
if not exist "%~dp0tailwindcss.exe" (
    echo bin\tailwindcss.exe introuvable : telecharger tailwindcss-windows-x64.exe v4.3.3 depuis
    echo https://github.com/tailwindlabs/tailwindcss/releases/tag/v4.3.3 et l'enregistrer sous bin\tailwindcss.exe.
    exit /b 1
)
"%~dp0tailwindcss.exe" -i "%~dp0..\resources\app.css" -o "%~dp0..\public\assets\css\app.css" --minify %*
