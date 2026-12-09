from pathlib import Path
from PIL import Image,ImageDraw,ImageFont,ImageFilter
import arabic_reshaper
from bidi.algorithm import get_display
import qrcode,shutil,math,wave,struct
ROOT=Path(__file__).resolve().parents[2]
OUT=Path(__file__).resolve().parent
SC=ROOT/"screenshots"
ICON=ROOT/"mobile/assets/branding/icon.png"
PLAY="https://play.google.com/store/apps/details?id=com.fiftysols.schoolpdf"
BLUE=(7,93,235);NAVY=(16,36,72);AQUA=(0,201,237);WHITE=(255,255,255)
MUTED=(113,129,157)
def f(n,k="ar"):
    path=r"C:\Windows\Fonts\segoeuib.ttf" if k=="en" else r"C:\Windows\Fonts\tahomabd.ttf"
    return ImageFont.truetype(path,n)
def show(d,s,x,y,n=44,color=NAVY,k="ar",mw=990):
    v=s if k=="en" else get_display(arabic_reshaper.reshape(s))
    font=f(n,k)
    while d.textbbox((0,0),v,font=font)[2]>mw and n>24:
        n-=1; font=f(n,k)
    bb=d.textbbox((0,0),v,font=font)
    d.text((round(x-(bb[2]-bb[0])/2),y),v,fill=color,font=font)
def bg(dark=False,h=1350):
    top,bottom=((9,40,93),(7,93,235)) if dark else ((249,252,255),(217,237,255))
    im=Image.new("RGB",(1080,h))
    d=ImageDraw.Draw(im)
    for y in range(h):
        a=y/max(1,h-1)
        d.line((0,y,1080,y),fill=tuple(round(top[j]*(1-a)+bottom[j]*a) for j in range(3)))
    decor=ImageDraw.Draw(im,"RGBA")
    decor.ellipse((-260,-350,480,390),fill=(0,201,237,40))
    decor.ellipse((740,750,1340,1350),fill=(0,201,237,27))
    decor.ellipse((800,-200,1200,190),outline=(255,255,255,50) if dark else (7,93,235,30),width=9)
    return im
def logo(im,x=75,y=46,size=100):
    item=Image.open(ICON).convert("RGB").resize((size,size),Image.Resampling.LANCZOS)
    im.paste(item,(x,y))
def header(im,dark):
    logo(im)
    d=ImageDraw.Draw(im)
    d.text((198,69),"School PDF",font=f(50,"en"),fill=WHITE if dark else NAVY)
    d.line((75,164,1000,164),fill=(129,207,252) if dark else (209,225,246),width=3)
def chip(im,s,x,y,w):
    d=ImageDraw.Draw(im);d.rounded_rectangle((x,y,x+w,y+69),radius=28,fill=WHITE)
    show(d,s,x+w/2,y+12,30,BLUE,mw=w-20)
def phone(im,source,x,y,w):
    src=Image.open(SC/source).convert("RGB").crop((155,365,790,1630))
    h=round(w*src.height/src.width)
    src=src.resize((w,h),Image.Resampling.LANCZOS)
    shadow=Image.new("RGBA",im.size,(0,0,0,0))
    ImageDraw.Draw(shadow).rounded_rectangle((x+10,y+17,x+w+10,y+h+17),radius=34,fill=(3,30,75,66))
    shadow=shadow.filter(ImageFilter.GaussianBlur(17))
    im.paste(Image.alpha_composite(im.convert("RGBA"),shadow).convert("RGB"))
    mask=Image.new("L",(w,h),0)
    ImageDraw.Draw(mask).rounded_rectangle((0,0,w-1,h-1),radius=28,fill=255)
    im.paste(src,(x,y),mask)
def footer(im,dark):
    d=ImageDraw.Draw(im)
    d.rounded_rectangle((72,1230,411,1309),radius=33,fill=WHITE if dark else BLUE)
    show(d,"تحميل مجاني",241,1247,35,BLUE if dark else WHITE,mw=320)
    d.text((744,1240),"Google Play",font=f(32,"en"),fill=WHITE if dark else NAVY)
    d.text((768,1288),"School PDF",font=f(22,"en"),fill=WHITE if dark else MUTED)
def make(i):
    dark=i in (1,3,5);im=bg(dark);header(im,dark);d=ImageDraw.Draw(im)
    heads=["المذاكرة بقت أسهل","واجبك في ملف واحد","ملفاتك تحت إيدك","للطلاب وأولياء الأمور","حمّل التطبيق دلوقتي"]
    subs=["حوّل صور الواجبات إلى PDF","تصوير وترتيب وحفظ ومشاركة","احتفظ بملفات PDF ونظّمها","صور الواجبات والدروس في ملفات مرتبة","ابدأ تنظيم ملفات الدراسة بسهولة"]
    show(d,heads[i-1],540,206,73,WHITE if dark else NAVY)
    show(d,subs[i-1],540,315,39,(207,244,255) if dark else BLUE)
    if i==1:
        phone(im,"04-pdf-ready.webp",319,423,440)
        chip(im,"صور الواجب",81,704,221)
        chip(im,"شارك ملفاتك",784,900,239)
    elif i==2:
        phone(im,"02-organize-my-files.webp",105,413,393)
        phone(im,"03-saved-file-actions.webp",586,413,393)
        chip(im,"كل أدواتك معاك",359,1135,361)
    elif i==3:
        phone(im,"02-organize-my-files.webp",325,413,435)
        chip(im,"البحث في الملفات",75,708,234)
        chip(im,"ترتيب حسب المادة",774,868,264)
    elif i==4:
        phone(im,"05-student-setup.webp",325,417,436)
        chip(im,"بدون حساب",82,708,223)
        chip(im,"PDF دون إنترنت",782,871,237)
    else:
        d.rounded_rectangle((196,437,884,1067),radius=49,fill=WHITE)
        im.paste(Image.open(ICON).convert("RGB").resize((178,178),Image.Resampling.LANCZOS),(451,465))
        show(d,"School PDF",540,651,54,NAVY,"en")
        qr=qrcode.QRCode(error_correction=qrcode.constants.ERROR_CORRECT_H,box_size=10,border=2)
        qr.add_data(PLAY);qr.make(fit=True)
        q=qr.make_image(fill_color="#102448",back_color="white").convert("RGB")
        q=q.resize((305,305),Image.Resampling.NEAREST)
        im.paste(q,(388,739))
        show(d,"امسح الكود للتحميل",540,1110,36,WHITE)
    footer(im,dark)
    return im
for i in range(1,6):
    im=make(i)
    png=OUT/f"image-{i:02d}.png";jpg=OUT/f"image-{i:02d}.jpg"
    im.save(png,optimize=True,dpi=(96,96))
    im.save(jpg,quality=91,progressive=True,subsampling=0)
    print("IMAGE",i,im.size,png.stat().st_size,jpg.stat().st_size,flush=True)
labels=["المذاكرة بقت أسهل","مميزات School PDF الحقيقية","تجربة التطبيق الفعلية","للطلاب وأولياء الأمور","حمّل School PDF مجانًا"]
for i,label in enumerate(labels,1):
    dark=i in (1,3,5)
    im=bg(dark,h=1920);logo(im,75,67,112)
    d=ImageDraw.Draw(im)
    d.text((215,93),"School PDF",font=f(53,"en"),fill=WHITE if dark else NAVY)
    show(d,label,540,259,53,WHITE if dark else NAVY)
    poster=Image.open(OUT/f"image-{i:02d}.png").resize((934,1168),Image.Resampling.LANCZOS)
    im.paste(poster,(73,419))
    d.rounded_rectangle((89,1653,991,1795),radius=36,fill=WHITE if dark else BLUE)
    show(d,"التحميل مجاني من Google Play",540,1684,43,BLUE if dark else WHITE,mw=880)
    d.text((337,1840),"School PDF  |  Google Play",font=f(30,"en"),fill=WHITE if dark else NAVY)
    im.save(OUT/f"scene-{i:02d}.png",optimize=True)
    print("SCENE",i,flush=True)
shutil.copyfile(OUT/"scene-01.png",OUT/"reel-cover.png")
# Original self-generated ambient composition. No samples from third-party music.
sr=32000;duration=23
chords=[[261.63,329.63,392,493.88],[220,261.63,329.63,392],[174.61,220,261.63,329.63],[196,246.94,293.66,392]]
with wave.open(str(OUT/"original-music.wav"),"wb") as au:
    au.setnchannels(1);au.setsampwidth(2);au.setframerate(sr)
    block=bytearray()
    for n in range(sr*duration):
        t=n/sr; chord=chords[int(t/5.75)%4]
        fade=min(1,t/1.7,(duration-t)/2.5)
        pulse=.64+.36*math.sin(2*math.pi*(t%2.875)/2.875)
        tone=sum(.13*math.sin(2*math.pi*f*t)+.025*math.sin(math.pi*f*t) for f in chord)
        bell=.032*math.sin(2*math.pi*chord[int(t)%4]*2*t)*((1-t%1)**2)
        val=int(max(-.9,min(.9,fade*(tone*pulse+bell)))*32767)
        block.extend(struct.pack("<h",val))
        if len(block)>=64000:
            au.writeframes(block);block.clear()
    if block:au.writeframes(block)
print("AUDIO_OK",flush=True)
