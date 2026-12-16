-- Tests de la logique pure du relevé (tools/reaper/lib/releve.lua).
-- Lancement, depuis la racine du dépôt, avec n'importe quel Lua 5.4 :
--   lua tools/reaper/tests/releve_test.lua
-- Aucun REAPER requis : le plugin est simulé par un faux en mémoire.

local tests_dir = arg and arg[0] and arg[0]:match("^(.*[/\\])") or "./"
package.path = tests_dir .. "../lib/?.lua;" .. package.path
local releve = require("releve")

local results = { passed = 0, failed = 0 }

local function test(name, fn)
  local ok, err = pcall(fn)
  if ok then
    results.passed = results.passed + 1
    print("ok    " .. name)
  else
    results.failed = results.failed + 1
    print("ECHEC " .. name .. "\n      " .. tostring(err))
  end
end

local function eq(actual, expected, label)
  if actual ~= expected then
    error(string.format("%s : attendu %q, obtenu %q", label or "valeur", tostring(expected), tostring(actual)), 2)
  end
end

-- Faux plugin : chaque paramètre a une valeur normalisée courante et une
-- fonction d'affichage. `fail_on` permet de simuler une erreur de REAPER.
local function fake_plugin(params, opts)
  opts = opts or {}
  local plugin = {}
  function plugin.info() return { name = opts.name or "VST3: Fake Amp (Rumblecast)", type = opts.type or "VST3" } end
  function plugin.param_count() return #params end
  function plugin.ident(i) return params[i + 1].ident end
  function plugin.param_name(i) return params[i + 1].name end
  function plugin.get(i) return params[i + 1].value end
  function plugin.set(i, v) params[i + 1].value = v end
  function plugin.formatted(i)
    local p = params[i + 1]
    if opts.fail_on == p.ident then error("REAPER a refusé") end
    return p.display(p.value)
  end
  function plugin.step_sizes(i)
    local p = params[i + 1]
    if p.step or p.toggle then return { step = p.step, toggle = p.toggle or false } end
    return nil
  end
  return plugin
end

local function percent(v) return string.format("%d %%", math.floor(v * 100 + 0.5)) end

local META = { reaper_version = "7.28/win64", surveyed_at = "2026-12-16T10:00:00Z" }

test("relève identifiant, nom et valeurs affichées d'un paramètre continu, de 0 à 1 par pas de 0,05", function()
  local plugin = fake_plugin({ { ident = "0:0", name = "Gain", value = 0.5, display = percent } })
  local survey = releve.survey(plugin, META)

  local gain = survey.parameters[1]
  eq(gain.ident, "0:0", "ident")
  eq(gain.name, "Gain", "nom")
  eq(gain.index, 0, "index")
  eq(#gain.values, 21, "nombre de positions")
  eq(gain.values[1].normalized, 0, "première position")
  eq(gain.values[1].display, "0 %", "affichage à 0")
  eq(gain.values[2].normalized, 0.05, "deuxième position")
  eq(gain.values[2].display, "5 %", "affichage à 0,05")
  eq(gain.values[21].normalized, 1, "dernière position")
  eq(gain.values[21].display, "100 %", "affichage à 1")
end)

test("décrit le plugin tel que REAPER le nomme, et le contexte du relevé", function()
  local survey = releve.survey(fake_plugin({}, { name = "VST: Fake Amp (Rumblecast)", type = "VST" }), META)
  eq(survey.format, "rumblecast-releve", "format")
  eq(survey.version, 1, "version")
  eq(survey.plugin.name, "VST: Fake Amp (Rumblecast)", "nom du plugin")
  eq(survey.plugin.type, "VST", "type du plugin")
  eq(survey.reaper_version, "7.28/win64", "version de REAPER")
  eq(survey.surveyed_at, "2026-12-16T10:00:00Z", "date")
  eq(#survey.parameters, 0, "aucun paramètre")
end)

test("ajoute les positions des crans d'un paramètre à crans", function()
  local modes = { "Clean", "Crunch", "Lead" }
  local plugin = fake_plugin({
    { ident = "1:mode", name = "Mode", value = 0, step = 0.5,
      display = function(v) return modes[math.floor(v * 2 + 0.5) + 1] end },
  })
  local mode = releve.survey(plugin, META).parameters[1]
  eq(mode.step, 0.5, "pas")
  eq(#mode.values, 21, "les crans 0, 0,5 et 1 sont déjà dans la grille")

  plugin = fake_plugin({
    { ident = "2:voicing", name = "Voicing", value = 0, step = 1 / 3, display = percent },
  })
  local voicing = releve.survey(plugin, META).parameters[1]
  eq(voicing.step, 0.333333, "pas arrondi")
  eq(#voicing.values, 23, "grille plus les crans 1/3 et 2/3")
  eq(voicing.values[8].normalized, 0.333333, "cran 1/3 à sa place dans l'ordre")
  eq(voicing.values[8].display, "33 %", "affichage au cran 1/3")
end)

test("signale un paramètre interrupteur", function()
  local plugin = fake_plugin({
    { ident = "3:bypass", name = "Bypass", value = 1, toggle = true, step = 1,
      display = function(v) return v >= 0.5 and "On" or "Off" end },
  })
  local bypass = releve.survey(plugin, META).parameters[1]
  eq(bypass.toggle, true, "interrupteur")
  eq(bypass.values[1].display, "Off", "affichage à 0")
  eq(bypass.values[21].display, "On", "affichage à 1")
end)

test("un paramètre continu n'a ni pas ni interrupteur", function()
  local gain = releve.survey(fake_plugin({ { ident = "0:0", name = "Gain", value = 0, display = percent } }), META).parameters[1]
  eq(gain.step, releve.NULL, "pas absent")
  eq(gain.toggle, false, "pas un interrupteur")
end)

test("restaure les valeurs initiales de tous les paramètres après le relevé", function()
  local params = {
    { ident = "0:0", name = "Gain", value = 0.37, display = percent },
    { ident = "1:1", name = "Bass", value = 0.81, step = 0.1, display = percent },
  }
  local survey = releve.survey(fake_plugin(params), META)
  eq(params[1].value, 0.37, "Gain restauré")
  eq(params[2].value, 0.81, "Bass restauré")
  eq(survey.parameters[1].initial, 0.37, "valeur initiale relevée")
end)

test("restaure les valeurs initiales même si le relevé échoue en cours de route", function()
  local params = {
    { ident = "0:0", name = "Gain", value = 0.37, display = percent },
    { ident = "1:1", name = "Bass", value = 0.81, display = percent },
  }
  local ok = pcall(releve.survey, fake_plugin(params, { fail_on = "1:1" }), META)
  eq(ok, false, "l'erreur remonte")
  eq(params[1].value, 0.37, "Gain restauré")
  eq(params[2].value, 0.81, "Bass restauré")
end)

test("sérialise le relevé en JSON lisible, aux clés dans un ordre stable", function()
  local plugin = fake_plugin({
    { ident = "0:0", name = "Gain", value = 0.5, display = percent },
  })
  local survey = releve.survey(plugin, META)
  local values = survey.parameters[1].values
  for k = #values, 3, -1 do values[k] = nil end -- on ne garde que deux positions

  local expected = table.concat({
    '{',
    '  "format": "rumblecast-releve",',
    '  "version": 1,',
    '  "plugin": {"name": "VST3: Fake Amp (Rumblecast)", "type": "VST3"},',
    '  "reaper_version": "7.28/win64",',
    '  "surveyed_at": "2026-12-16T10:00:00Z",',
    '  "grid_step": 0.05,',
    '  "parameters": [',
    '    {',
    '      "index": 0,',
    '      "ident": "0:0",',
    '      "name": "Gain",',
    '      "initial": 0.5,',
    '      "step": null,',
    '      "toggle": false,',
    '      "values": [',
    '        {"normalized": 0, "display": "0 %"},',
    '        {"normalized": 0.05, "display": "5 %"}',
    '      ]',
    '    }',
    '  ]',
    '}',
    '',
  }, "\n")
  eq(releve.to_json(survey), expected, "JSON")
end)

test("un relevé sans paramètre sérialise une liste vide", function()
  local json = releve.to_json(releve.survey(fake_plugin({}), META))
  assert(json:find('"parameters": []', 1, true), "liste vide attendue dans :\n" .. json)
end)

test("échappe les guillemets, barres obliques inverses et caractères de contrôle", function()
  local plugin = fake_plugin({
    { ident = "0:0", name = 'Tone "Pro"\\X', value = 0, display = function() return "a\tb\nc\1" end },
  })
  local json = releve.to_json(releve.survey(plugin, META))
  assert(json:find('"name": "Tone \\"Pro\\"\\\\X"', 1, true), "nom mal échappé dans :\n" .. json)
  assert(json:find('"display": "a\\tb\\nc\\u0001"', 1, true), "affichage mal échappé dans :\n" .. json)
end)

test("conserve l'UTF-8 valide et remplace les octets invalides", function()
  local plugin = fake_plugin({
    { ident = "0:0", name = "Fréquence", value = 0, display = function() return "90\xB0" end },
  })
  local json = releve.to_json(releve.survey(plugin, META))
  assert(json:find('"name": "Fréquence"', 1, true), "UTF-8 valide altéré dans :\n" .. json)
  assert(json:find('"display": "90\u{FFFD}"', 1, true), "octet invalide non remplacé dans :\n" .. json)
end)

test("nomme le fichier de relevé d'après le nom du plugin dans REAPER", function()
  eq(releve.file_name({ plugin = { name = "VST3: Blue Cat's Free Amp (Blue Cat Audio)" } }),
    "vst3-blue-cat-s-free-amp-blue-cat-audio.json", "VST3")
  eq(releve.file_name({ plugin = { name = "VST: B.O.D. (TSE Audio)" } }),
    "vst-b-o-d-tse-audio.json", "VST2")
end)

print(string.format("\n%d réussi(s), %d échoué(s)", results.passed, results.failed))
if results.failed > 0 then os.exit(1) end
