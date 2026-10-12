@echo off
chcp 65001 >nul
setlocal enabledelayedexpansion

echo ==================================================
echo   Deploy Seletivo Planeta Pet - Analisando Itens
echo ==================================================
echo.

set SERVIDOR=viniciusbxc@100.84.33.18
set DESTINO=/var/www/planeta_pet/

echo --- Verificando Ficheiros ---
for %%A in (*) do (
    :: O if abaixo impede que o script envie o proprio ficheiro .bat para o servidor
    if not "%%A"=="%~nx0" (
        set UPLOAD=N
        set /p UPLOAD="Subir o ficheiro '%%A'? (S/N): "
        if /I "!UPLOAD!"=="S" (
            echo Enviando %%A...
            scp "%%A" %SERVIDOR%:%DESTINO%
        )
    )
)

echo.
echo --- Verificando Pastas ---
for /d %%D in (*) do (
    set UPLOAD=N
    set /p UPLOAD="Subir a pasta '%%D' inteira? (S/N): "
    if /I "!UPLOAD!"=="S" (
        echo Enviando pasta %%D...
        scp -r "%%D" %SERVIDOR%:%DESTINO%
    )
)

echo.
echo [Finalizando] Ajustando permissoes e reiniciando o site...
ssh %SERVIDOR% "sudo chmod -R 755 %DESTINO% && sudo chmod -R 777 %DESTINO%img && docker restart planeta-pet-site"

echo.
echo Deploy finalizado!
pause