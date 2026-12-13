#!/usr/bin/env bash
#
# Teste de fumaça (smoke test) dos CRUDs de moradores e unidades (1:N), sem jq.
# Uso: ./scripts/smoke-test.sh
# Variáveis opcionais: API_URL (padrão http://localhost:8081),
#                      FRONTEND_URL (padrão http://localhost:8080)

set -euo pipefail

API_URL="${API_URL:-http://localhost:8081}"
FRONTEND_URL="${FRONTEND_URL:-http://localhost:8080}"

falhas=0

verificar_status() {
  local descricao="$1" esperado="$2" obtido="$3"

  if [ "$obtido" = "$esperado" ]; then
    printf '  [OK]   %s (HTTP %s)\n' "$descricao" "$obtido"
  else
    printf '  [FALHA] %s: esperado HTTP %s, obtido %s\n' "$descricao" "$esperado" "$obtido"
    falhas=$((falhas + 1))
  fi
}

calcular_digito() {
  local numeros="$1" peso=$((${#1} + 1)) soma=0 digito resto

  for ((indice = 0; indice < ${#numeros}; indice++)); do
    digito=${numeros:indice:1}
    soma=$((soma + digito * peso))
    peso=$((peso - 1))
  done

  resto=$((soma % 11))
  if [ "$resto" -lt 2 ]; then echo 0; else echo $((11 - resto)); fi
}

gerar_cpf_valido() {
  local base cpf
  base=$(printf '%09d' $((RANDOM * 32768 + RANDOM)) | cut -c1-9)
  cpf="${base}$(calcular_digito "$base")"
  cpf="${cpf}$(calcular_digito "$cpf")"
  echo "$cpf"
}

status_http() {
  curl -s -o /dev/null -w '%{http_code}' "$@"
}

echo "== 1. Health check da API =="
status=$(status_http "$API_URL/health")
verificar_status 'GET /health' '200' "$status"

echo "== 2. Frontend servido pelo Apache =="
status=$(status_http "$FRONTEND_URL/")
verificar_status 'GET / (frontend)' '200' "$status"

echo "== 3. CORS no preflight =="
cabecalho=$(curl -s -o /dev/null -D - -X OPTIONS "$API_URL/moradores" \
  -H 'Origin: http://localhost:8080' \
  -H 'Access-Control-Request-Method: POST' | tr -d '\r' | grep -i '^access-control-allow-origin:' || true)
verificar_status 'Header Access-Control-Allow-Origin' \
  'access-control-allow-origin: http://localhost:8080' \
  "$(echo "$cabecalho" | tr '[:upper:]' '[:lower:]')"

echo "== 4. Cadastro de morador (POST /moradores) =="
cpf=$(gerar_cpf_valido)
payload=$(printf '{"nome":"Maria da Silva","cpf":"%s","rg":"12.345.678-9","nome_genitora":"Ana da Silva"}' "$cpf")

resposta=$(curl -s -w '\n%{http_code}' -X POST "$API_URL/moradores" \
  -H 'Content-Type: application/json' -d "$payload")
status=$(echo "$resposta" | tail -n 1)
corpo=$(echo "$resposta" | sed '$d')
verificar_status 'POST /moradores' '201' "$status"

id=$(printf '%s' "$corpo" | sed -n 's/.*"id":\([0-9]*\).*/\1/p')
if [ -n "$id" ]; then
  echo "  [OK]   id morador retornado: $id"
else
  echo "  [FALHA] resposta sem id: $corpo"
  falhas=$((falhas + 1))
  exit 1
fi

echo "== 5. CPF duplicado e inválido devem ser rejeitados =="
status=$(status_http -X POST "$API_URL/moradores" -H 'Content-Type: application/json' -d "$payload")
verificar_status 'POST /moradores (CPF repetido)' '422' "$status"

status=$(status_http -X POST "$API_URL/moradores" -H 'Content-Type: application/json' \
  -d '{"nome":"Joao Souza","cpf":"111.111.111-11","rg":"MG-1234567","nome_genitora":"Rita Souza"}')
verificar_status 'POST /moradores (CPF inválido)' '422' "$status"

echo "== 6. Listagem e busca de moradores (GET) =="
status=$(status_http "$API_URL/moradores")
verificar_status 'GET /moradores' '200' "$status"

status=$(status_http "$API_URL/moradores/$id")
verificar_status "GET /moradores/$id" '200' "$status"

echo "== 7. Atualização de morador (PUT) =="
atualizado=$(printf '{"nome":"Maria da Silva Santos","cpf":"%s","rg":"12.345.678-9","nome_genitora":"Ana da Silva"}' "$cpf")
resposta=$(curl -s -w '\n%{http_code}' -X PUT "$API_URL/moradores/$id" \
  -H 'Content-Type: application/json' -d "$atualizado")
status=$(echo "$resposta" | tail -n 1)
corpo=$(echo "$resposta" | sed '$d')
verificar_status "PUT /moradores/$id" '200' "$status"

if printf '%s' "$corpo" | grep -q 'Maria da Silva Santos'; then
  echo '  [OK]   nome atualizado na resposta'
else
  echo "  [FALHA] nome não atualizado: $corpo"
  falhas=$((falhas + 1))
fi

status=$(status_http -X PUT "$API_URL/moradores/$id" \
  -H 'Content-Type: application/json' -d "$atualizado")
verificar_status "PUT /moradores/$id (mesmos dados)" '200' "$status"

status=$(status_http -X PUT "$API_URL/moradores/999999" \
  -H 'Content-Type: application/json' -d "$atualizado")
verificar_status 'PUT /moradores/999999 (id inexistente)' '404' "$status"

echo "== 8. CRUD de unidades e integridade 1:N (/unidades) =="
bloco="Bloco S$((RANDOM % 90 + 10))"
payload_unidade=$(printf '{"bloco":"%s","numero_apartamento":"101","andar":1,"id_morador":%s}' "$bloco" "$id")

resposta=$(curl -s -w '\n%{http_code}' -X POST "$API_URL/unidades" \
  -H 'Content-Type: application/json' -d "$payload_unidade")
status=$(echo "$resposta" | tail -n 1)
corpo=$(echo "$resposta" | sed '$d')
verificar_status 'POST /unidades' '201' "$status"

id_unidade=$(printf '%s' "$corpo" | sed -n 's/.*"id":\([0-9]*\).*/\1/p')
if [ -n "$id_unidade" ]; then
  echo "  [OK]   id unidade retornado: $id_unidade"
else
  echo "  [FALHA] resposta de unidade sem id: $corpo"
  falhas=$((falhas + 1))
  exit 1
fi

status=$(status_http -X POST "$API_URL/unidades" -H 'Content-Type: application/json' -d "$payload_unidade")
verificar_status 'POST /unidades (bloco + apto repetidos)' '422' "$status"

status=$(status_http "$API_URL/unidades")
verificar_status 'GET /unidades' '200' "$status"

status=$(status_http "$API_URL/unidades/$id_unidade")
verificar_status "GET /unidades/$id_unidade" '200' "$status"

unidade_atualizada=$(printf '{"bloco":"%s","numero_apartamento":"101","andar":0,"id_morador":%s}' "$bloco" "$id")
status=$(status_http -X PUT "$API_URL/unidades/$id_unidade" -H 'Content-Type: application/json' -d "$unidade_atualizada")
verificar_status "PUT /unidades/$id_unidade (andar térreo)" '200' "$status"

status=$(status_http -X DELETE "$API_URL/moradores/$id")
verificar_status "DELETE /moradores/$id (vinculado a unidade deve retornar 409)" '409' "$status"

status=$(status_http -X DELETE "$API_URL/unidades/$id_unidade")
verificar_status "DELETE /unidades/$id_unidade" '204' "$status"

status=$(status_http "$API_URL/unidades/$id_unidade")
verificar_status "GET /unidades/$id_unidade após exclusão" '404' "$status"

echo "== 9. Remoção do morador após desvincular unidade (DELETE) =="
status=$(status_http -X DELETE "$API_URL/moradores/$id")
verificar_status "DELETE /moradores/$id" '204' "$status"

status=$(status_http -X DELETE "$API_URL/moradores/$id")
verificar_status "DELETE /moradores/$id (já removido)" '404' "$status"

status=$(status_http "$API_URL/moradores/$id")
verificar_status "GET /moradores/$id após exclusão" '404' "$status"

echo "== 10. Método não permitido (405 + Allow) =="
cabecalhos=$(curl -s -o /dev/null -D - -X PATCH "$API_URL/moradores" \
  -H 'Content-Type: application/json' -d '{}' | tr -d '\r')
status=$(printf '%s\n' "$cabecalhos" | head -n 1 | awk '{print $2}')
verificar_status 'PATCH /moradores' '405' "$status"

allow=$(printf '%s\n' "$cabecalhos" | grep -i '^allow:' | sed 's/^[Aa]llow: *//' || true)
if printf '%s' "$allow" | grep -q 'GET' && printf '%s' "$allow" | grep -q 'POST'; then
  echo "  [OK]   cabeçalho Allow: $allow"
else
  echo "  [FALHA] cabeçalho Allow ausente ou incompleto: $allow"
  falhas=$((falhas + 1))
fi

echo "== 11. Rota inexistente =="
status=$(status_http "$API_URL/nao-existe")
verificar_status 'GET /nao-existe' '404' "$status"

if [ "$falhas" -gt 0 ]; then
  echo
  echo "Resultado: $falhas verificação(ões) com falha."
  exit 1
fi

echo
echo "Resultado: todas as verificações passaram."
