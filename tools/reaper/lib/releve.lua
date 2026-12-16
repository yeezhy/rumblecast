-- Rumblecast : logique pure du relevé d'un plugin (glossaire : Relevé, PluginSurvey).
--
-- Ce module ne fait aucun appel à l'API REAPER : il reçoit un « plugin »,
-- c'est-à-dire une table de fonctions (voir `M.survey`), ce qui permet de le
-- tester hors de REAPER avec un faux plugin. Lua 5.4 (celui de REAPER).
-- Le format produit est documenté dans catalog/releves/README.md.

local M = {}

M.FORMAT = "rumblecast-releve"
M.VERSION = 1
M.GRID_STEP = 0.05
-- Au-delà de ce nombre de crans, on s'en tient à la grille (un paramètre à
-- 1000 crans est en pratique continu).
M.MAX_STEPS = 128

-- Valeur JSON null (un nil disparaîtrait de la table).
M.NULL = setmetatable({}, { __name = "null", __tostring = function() return "null" end })

local ARRAY = { __name = "array" }
local function array(t) return setmetatable(t or {}, ARRAY) end

local function round6(x) return math.floor(x * 1e6 + 0.5) / 1e6 end

-- Positions normalisées relevées : la grille 0..1 par pas de GRID_STEP, plus
-- les crans du paramètre s'il est à crans (pas normalisé `step`).
function M.positions(step)
  local seen, list = {}, {}
  local function add(x)
    x = round6(math.min(1, math.max(0, x)))
    if not seen[x] then
      seen[x] = true
      list[#list + 1] = x
    end
  end
  local n = math.floor(1 / M.GRID_STEP + 0.5)
  for k = 0, n do add(k / n) end
  if step and step > 0 then
    local count = math.floor(1 / step + 0.5)
    if count <= M.MAX_STEPS then
      for k = 0, count do add(k * step) end
    end
  end
  table.sort(list)
  return list
end

-- Relève tous les paramètres d'un plugin.
--
-- `plugin` est une table de fonctions (indices de paramètres à partir de 0) :
--   info()          -> { name = "VST3: …", type = "VST3" }
--   param_count()   -> nombre de paramètres
--   ident(i)        -> identifiant stable (TrackFX_GetParamIdent)
--   param_name(i)   -> nom (TrackFX_GetParamName)
--   get(i)          -> valeur normalisée courante
--   set(i, v)       -> règle la valeur normalisée
--   formatted(i)    -> valeur affichée courante (TrackFX_GetFormattedParamValue)
--   step_sizes(i)   -> nil, ou { step = pas normalisé ou nil, toggle = booléen }
-- `meta` : { reaper_version = "…", surveyed_at = "AAAA-MM-JJTHH:MM:SSZ" }.
--
-- Toutes les valeurs initiales sont restaurées à la fin, y compris en cas
-- d'erreur (l'erreur est ensuite relancée).
function M.survey(plugin, meta)
  local count = plugin.param_count()
  local initials = {}
  for i = 0, count - 1 do initials[i] = plugin.get(i) end

  local ok, result = pcall(function()
    local parameters = array()
    for i = 0, count - 1 do
      local steps = plugin.step_sizes(i)
      local step = steps and steps.step or nil
      local values = array()
      for _, position in ipairs(M.positions(step)) do
        plugin.set(i, position)
        values[#values + 1] = { normalized = position, display = plugin.formatted(i) }
      end
      plugin.set(i, initials[i])
      parameters[#parameters + 1] = {
        index = i,
        ident = plugin.ident(i),
        name = plugin.param_name(i),
        initial = round6(initials[i]),
        step = step and round6(step) or M.NULL,
        toggle = (steps and steps.toggle) and true or false,
        values = values,
      }
    end
    return parameters
  end)

  for i = 0, count - 1 do plugin.set(i, initials[i]) end
  if not ok then error(result, 0) end

  local info = plugin.info()
  return {
    format = M.FORMAT,
    version = M.VERSION,
    plugin = { name = info.name, type = info.type },
    reaper_version = meta.reaper_version,
    surveyed_at = meta.surveyed_at,
    grid_step = M.GRID_STEP,
    parameters = result,
  }
end

-- Nom de fichier du relevé, dérivé du nom du plugin dans REAPER.
function M.file_name(survey)
  local slug = survey.plugin.name:lower():gsub("[^%w]+", "-"):gsub("^%-+", ""):gsub("%-+$", "")
  return slug .. ".json"
end

-- Sérialisation JSON ---------------------------------------------------------

local KEY_ORDER = {
  "format", "version", "plugin", "index", "ident", "name", "type",
  "reaper_version", "surveyed_at", "grid_step", "parameters",
  "initial", "step", "toggle", "values", "normalized", "display",
}
local KEY_RANK = {}
for rank, key in ipairs(KEY_ORDER) do KEY_RANK[key] = rank end

local function sorted_keys(t)
  local keys = {}
  for k in pairs(t) do keys[#keys + 1] = k end
  table.sort(keys, function(a, b)
    local ra, rb = KEY_RANK[a] or math.huge, KEY_RANK[b] or math.huge
    if ra ~= rb then return ra < rb end
    return a < b
  end)
  return keys
end

-- Remplace les octets qui ne forment pas de l'UTF-8 valide par U+FFFD,
-- pour que le fichier reste lisible par json_decode côté PHP.
local function valid_utf8(s)
  local out, pos = {}, 1
  while pos <= #s do
    local ok, bad = utf8.len(s, pos)
    if ok then
      out[#out + 1] = s:sub(pos)
      break
    end
    out[#out + 1] = s:sub(pos, bad - 1)
    out[#out + 1] = "\u{FFFD}"
    pos = bad + 1
  end
  return table.concat(out)
end

local ESCAPES = { ['"'] = '\\"', ["\\"] = "\\\\", ["\n"] = "\\n", ["\r"] = "\\r", ["\t"] = "\\t" }

local function encode_string(s)
  s = valid_utf8(s):gsub('[%c"\\]', function(c)
    return ESCAPES[c] or string.format("\\u%04x", c:byte())
  end)
  return '"' .. s .. '"'
end

local function encode_number(x)
  if math.type(x) == "integer" then return tostring(x) end
  if x ~= x or x == math.huge or x == -math.huge then error("nombre non représentable en JSON : " .. tostring(x)) end
  local s = string.format("%.6f", round6(x)):gsub("0+$", ""):gsub("%.$", "")
  if s == "-0" then s = "0" end
  return s
end

local function is_scalar(v) return type(v) ~= "table" or v == M.NULL end

local encode

local function encode_array(t, indent)
  if #t == 0 then return "[]" end
  local inner = indent .. "  "
  local items = {}
  for i, v in ipairs(t) do items[i] = inner .. encode(v, inner) end
  return "[\n" .. table.concat(items, ",\n") .. "\n" .. indent .. "]"
end

local function encode_object(t, indent)
  local keys = sorted_keys(t)
  local flat = true
  for _, k in ipairs(keys) do
    if not is_scalar(t[k]) then flat = false break end
  end
  local items = {}
  if flat then
    for i, k in ipairs(keys) do items[i] = encode_string(k) .. ": " .. encode(t[k], indent) end
    return "{" .. table.concat(items, ", ") .. "}"
  end
  local inner = indent .. "  "
  for i, k in ipairs(keys) do items[i] = inner .. encode_string(k) .. ": " .. encode(t[k], inner) end
  return "{\n" .. table.concat(items, ",\n") .. "\n" .. indent .. "}"
end

encode = function(v, indent)
  if v == M.NULL then return "null" end
  local kind = type(v)
  if kind == "string" then return encode_string(v) end
  if kind == "number" then return encode_number(v) end
  if kind == "boolean" then return tostring(v) end
  if kind == "table" then
    if getmetatable(v) == ARRAY then return encode_array(v, indent) end
    return encode_object(v, indent)
  end
  error("valeur non sérialisable en JSON : " .. kind)
end

-- Relevé -> texte JSON (indenté, clés dans un ordre stable, fin de ligne finale).
function M.to_json(survey)
  return encode(survey, "") .. "\n"
end

return M
