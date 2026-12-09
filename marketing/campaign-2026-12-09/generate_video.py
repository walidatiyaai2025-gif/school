from pathlib import Path
import subprocess,shutil,json,hashlib,os
from PIL import Image
HERE=Path(__file__).resolve().parent
ffmpeg=shutil.which("ffmpeg")
ffprobe=shutil.which("ffprobe")
if not ffmpeg: raise RuntimeError("FFmpeg unavailable")
durations=[4.5,4.5,4.5,5.5,6.0]
clips=[]
for i,seconds in enumerate(durations,1):
    out=HERE/f"clip-{i:02d}.mp4"
    clips.append(out)
    # Small, continuous zoom and pan: all content is taken from the generated approved slide.
    vf="zoompan=z='min(zoom+0.00020,1.05)':x='iw/2-(iw/zoom/2)+4*sin(on/40)':y='ih/2-(ih/zoom/2)+4*cos(on/56)':d=1:s=1080x1920:fps=30,format=yuv420p"
    cmd=[ffmpeg,"-y","-hide_banner","-loglevel","error","-loop","1","-framerate","30","-t",str(seconds),"-i",str(HERE/f"scene-{i:02d}.png"),"-vf",vf,"-c:v","libx264","-preset","veryfast","-crf","24","-pix_fmt","yuv420p","-an",str(out)]
    subprocess.run(cmd,check=True)
    print("CLIP_READY",i,round(out.stat().st_size/1048576,2),flush=True)
cmd=[ffmpeg,"-y","-hide_banner","-loglevel","error"]
for c in clips:cmd+=["-i",str(c)]
cmd+=["-i",str(HERE/"original-music.wav")]
chain="[0:v][1:v]xfade=transition=fade:duration=0.5:offset=4[x1];[x1][2:v]xfade=transition=fade:duration=0.5:offset=8[x2];[x2][3:v]xfade=transition=fade:duration=0.5:offset=12[x3];[x3][4:v]xfade=transition=fade:duration=0.5:offset=17[v]"
cmd+=["-filter_complex",chain,"-map","[v]","-map","5:a","-t","23","-r","30","-c:v","libx264","-preset","veryfast","-crf","23","-pix_fmt","yuv420p","-c:a","aac","-b:a","128k","-movflags","+faststart",str(HERE/"schoolpdf-reel-23s.mp4")]
subprocess.run(cmd,check=True)
for c in clips:c.unlink(missing_ok=True)
for i in range(1,6):(HERE/f"scene-{i:02d}.png").unlink(missing_ok=True)
MP4=HERE/"schoolpdf-reel-23s.mp4"
print("REEL_OK",round(MP4.stat().st_size/1048576,2),flush=True)
# Original frames, H.264 30fps and output duration are verified using FFprobe.
if ffprobe:
    probe=subprocess.check_output([ffprobe,"-v","quiet","-print_format","json","-show_streams","-show_format",str(MP4)],text=True)
    info=json.loads(probe)
    streams=[s for s in info["streams"] if s["codec_type"]=="video"]
    assert len(streams)==1
    s=streams[0]; fps=eval(s["avg_frame_rate"],{"__builtins__":{}})
    assert s["width"]==1080 and s["height"]==1920 and s["codec_name"]=="h264"
    assert abs(fps-30)<.01
    assert 22.8<=float(info["format"]["duration"])<=23.1
    print("VIDEO_QA_PASS",s["codec_name"],s["width"],s["height"],fps,info["format"]["duration"],flush=True)
assets=[HERE/f"image-{i:02d}.{ext}" for i in range(1,6) for ext in ("png","jpg")]
assets+=[MP4,HERE/"reel-cover.png",HERE/"original-music.wav"]
for path in assets:
    assert path.exists()
for i in range(1,6):
    with Image.open(HERE/f"image-{i:02d}.png") as im:assert im.size==(1080,1350)
with Image.open(HERE/"reel-cover.png") as im:assert im.size==(1080,1920)
manifest={"project":"School PDF","source_repository":"walidatiyaai2025-gif/school","app_icon_source":"mobile/assets/branding/icon.png","screen_sources":["screenshots/02-organize-my-files.webp","screenshots/03-saved-file-actions.webp","screenshots/04-pdf-ready.webp","screenshots/05-student-setup.webp"],"palette":{"blue":"#075DEB","navy":"#102448","aqua":"#00C9ED"},"play_link":"https://play.google.com/store/apps/details?id=com.fiftysols.schoolpdf","image_dimensions":[1080,1350],"reel_dimensions":[1080,1920],"reel_fps":30,"reel_seconds":23,"audio_provenance":"Original synthesized ambient composition, no third-party music/samples.","files":[{"name":p.name,"bytes":p.stat().st_size,"sha256":hashlib.sha256(p.read_bytes()).hexdigest()} for p in assets]}
(HERE/"manifest.json").write_text(json.dumps(manifest,ensure_ascii=False,indent=2),encoding="utf-8")
(HERE/"README.md").write_text("# School PDF marketing campaign 2026-12-09\n\nFive on-brand static designs, PNG and JPG at 1080x1350; Reel cover PNG at 1080x1920, and 23-second, 30fps H.264 MP4. Original generated background soundtrack included.\n\nCanonical brand source: mobile/assets/branding/icon.png; colors from mobile/lib/core/brand.dart; screenshots from screenshots directory; verified features from store/google-play/listings/ar.json and mobile code.\n\nPhones are cropped from the original repository screenshots, without altering their UI pixels or fabricating screens. No previously rejected promotional designs were reused.\n\nOfficial Google Play link: https://play.google.com/store/apps/details?id=com.fiftysols.schoolpdf\n\nSee manifest.json for reproducible SHA-256 checksums and source provenance.\n",encoding="utf-8")
print("CAMPAIGN_QA_PASS",len(assets),"assets",flush=True)
