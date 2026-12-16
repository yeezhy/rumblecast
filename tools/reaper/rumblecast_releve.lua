-- @description Rumblecast : relevé des paramètres d'un plugin
-- @about
--   Outil de développement. Relève le premier plugin de la piste sélectionnée
--   (ou celui choisi s'il y en a plusieurs) et écrit le relevé dans
--   catalog/releves/ du dépôt. Voir tools/reaper/README.md.
--
-- Ce fichier ne contient que les appels à l'API REAPER ; la logique (positions,
-- restauration, JSON) est dans lib/releve.lua.

local script_dir = debug.getinfo(1, "S").source:match("^@(.*[/\\])") or ""
package.path = script_dir .. "lib/?.lua;" .. package.path
local releve = require("releve")

local TITLE = "Rumblecast : relevé"
local OUTPUT_DIR = script_dir .. "../../catalog/releves/"

-- Modes d'automation qui écriraient une enveloppe pendant le relevé :
-- 2 = Touch, 3 = Write, 4 = Latch.
local WRITING_AUTOMATION_MODES = { [2] = true, [3] = true, [4] = true }

local function fail(message)
  reaper.ShowMessageBox(message, TITLE, 0)
end

local function choose_fx(track)
  local count = reaper.TrackFX_GetCount(track)
  if count == 0 then return nil, "La piste sélectionnée n'a aucun plugin." end
  if count == 1 then return 0 end
  local ok, answer = reaper.GetUserInputs(TITLE, 1, "Numéro du plugin (1 à " .. count .. ")", "1")
  if not ok then return nil end
  local n = tonumber(answer)
  if not n or n ~= math.floor(n) or n < 1 or n > count then
    return nil, "Numéro de plugin invalide : " .. answer
  end
  return math.tointeger(n) - 1
end

-- Adaptateur : le « plugin » attendu par releve.survey, branché sur REAPER.
local function reaper_plugin(track, fx)
  local plugin = {}

  function plugin.info()
    -- fx_name donne le nom d'origine même si l'utilisateur a renommé le plugin.
    local ok, name = reaper.TrackFX_GetNamedConfigParm(track, fx, "fx_name")
    if not ok or name == "" then ok, name = reaper.TrackFX_GetFXName(track, fx, "") end
    local _, fx_type = reaper.TrackFX_GetNamedConfigParm(track, fx, "fx_type")
    return { name = name, type = fx_type or "" }
  end

  function plugin.param_count() return reaper.TrackFX_GetNumParams(track, fx) end

  function plugin.ident(i)
    local _, ident = reaper.TrackFX_GetParamIdent(track, fx, i)
    return ident
  end

  function plugin.param_name(i)
    local _, name = reaper.TrackFX_GetParamName(track, fx, i, "")
    return name
  end

  function plugin.get(i) return reaper.TrackFX_GetParamNormalized(track, fx, i) end

  function plugin.set(i, value) reaper.TrackFX_SetParamNormalized(track, fx, i, value) end

  function plugin.formatted(i)
    local _, display = reaper.TrackFX_GetFormattedParamValue(track, fx, i, "")
    return display
  end

  function plugin.step_sizes(i)
    local ok, step, _, _, is_toggle = reaper.TrackFX_GetParameterStepSizes(track, fx, i)
    if not ok then return nil end
    if is_toggle then return { step = 1, toggle = true } end
    if not step or step <= 0 then return nil end
    -- Le pas est exprimé dans l'échelle du paramètre (min..max) : on le ramène
    -- à l'échelle normalisée 0..1.
    local _, min, max = reaper.TrackFX_GetParam(track, fx, i)
    if not min or not max or max <= min then return nil end
    return { step = step / (max - min), toggle = false }
  end

  return plugin
end

local function write_file(path, content)
  local file, err = io.open(path, "wb")
  if not file then return false, err end
  file:write(content)
  file:close()
  return true
end

local function main()
  local track = reaper.GetSelectedTrack(0, 0)
  if not track then return fail("Sélectionne d'abord la piste qui porte le plugin à relever.") end

  if WRITING_AUTOMATION_MODES[math.tointeger(reaper.GetMediaTrackInfo_Value(track, "I_AUTOMODE"))]
    or WRITING_AUTOMATION_MODES[reaper.GetGlobalAutomationOverride()] then
    return fail("Le relevé écrirait de l'automation : passe la piste et le mode global en Trim/Read.")
  end

  local fx, err = choose_fx(track)
  if not fx then
    if err then fail(err) end
    return
  end

  reaper.Undo_BeginBlock()
  reaper.PreventUIRefresh(1)
  local ok, survey = pcall(releve.survey, reaper_plugin(track, fx), {
    reaper_version = reaper.GetAppVersion(),
    surveyed_at = os.date("!%Y-%m-%dT%H:%M:%SZ"),
  })
  reaper.PreventUIRefresh(-1)
  reaper.Undo_EndBlock(TITLE, -1)
  if not ok then return fail("Le relevé a échoué (valeurs initiales restaurées) :\n" .. tostring(survey)) end

  reaper.RecursiveCreateDirectory(OUTPUT_DIR, 0)
  local path = OUTPUT_DIR .. releve.file_name(survey)
  local written, write_err = write_file(path, releve.to_json(survey))
  if not written then return fail("Impossible d'écrire le relevé :\n" .. tostring(write_err)) end

  reaper.ShowMessageBox(string.format("Relevé de %s (%d paramètres) écrit dans :\n%s",
    survey.plugin.name, #survey.parameters, path), TITLE, 0)
end

main()
