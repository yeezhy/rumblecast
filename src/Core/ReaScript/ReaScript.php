<?php

declare(strict_types=1);

namespace App\Core\ReaScript;

use App\Core\FxChain\FxChain;
use App\Core\ToneSheet\Song;

/**
 * Generates the Lua ReaScript that builds an FX chain on the selected track (ADR 0001).
 * Each parameter is found by its stable identifier, because parameter indexes change between plugin versions.
 */
final class ReaScript
{
    private const string HEADER = <<<'LUA'
        local function add_fx(track, names)
          for _, name in ipairs(names) do
            local fx = reaper.TrackFX_AddByName(track, name, false, -1)
            if fx >= 0 then return fx end
          end
          error("Plugin not found in REAPER: " .. names[1])
        end

        local function set_param(track, fx, ident, value)
          local param = reaper.TrackFX_GetParamFromIdent(track, fx, ident)
          if param < 0 then error("Parameter " .. ident .. " not found") end
          reaper.TrackFX_SetParamNormalized(track, fx, param, value)
        end

        local track = reaper.GetSelectedTrack(0, 0)
        if not track then
          reaper.ShowMessageBox("Select a track, then run the script again.", "Rumblecast", 0)
          return
        end

        local function build()
          local fx

        LUA;

    public static function generate(FxChain $fxChain, Song $song): string
    {
        $songName = self::oneLine(sprintf('%s - %s', $song->artist, $song->title));
        $lua = sprintf("-- Rumblecast FX chain: %s\n-- In REAPER, select a track, then run this script (Actions > Load ReaScript).\n\n", $songName);
        foreach ($fxChain->steps as $step) {
            if ($step->plugin->provisional) {
                $lua .= "-- Warning: some values come from provisional plugin surveys, not yet measured in REAPER.\n\n";
                break;
            }
        }
        $lua .= self::HEADER;

        foreach ($fxChain->steps as $position => $step) {
            $lua .= sprintf("\n  -- %d. %s (emulates %s)\n", $position + 1, self::oneLine($step->plugin->name), self::oneLine($step->emulates->name));
            $lua .= sprintf("  fx = add_fx(track, {%s})\n", implode(', ', array_map(self::string(...), $step->plugin->reaperNames)));
            foreach ($step->parameters as $parameter) {
                $lua .= sprintf(
                    "  set_param(track, fx, %s, %s) -- %s: %s\n",
                    self::string($parameter->ident),
                    self::number($parameter->normalized),
                    self::oneLine($parameter->label),
                    self::oneLine($parameter->display),
                );
            }
        }

        return $lua.sprintf(<<<'LUA'
            end

            reaper.Undo_BeginBlock()
            local ok, err = pcall(build)
            reaper.Undo_EndBlock(%s, -1)
            if not ok then
              reaper.ShowMessageBox(tostring(err), "Rumblecast", 0)
            end

            LUA, self::string('Rumblecast: '.$songName));
    }

    private static function string(string $value): string
    {
        return '"'.str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '\\n', '\\r'], $value).'"';
    }

    private static function number(float $value): string
    {
        return rtrim(rtrim(sprintf('%.6F', $value), '0'), '.');
    }

    private static function oneLine(string $text): string
    {
        return preg_replace('/\s+/', ' ', $text) ?? '';
    }
}
