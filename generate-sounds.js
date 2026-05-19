/**
 * 生成游戏音效 MP3/WAV 的 Python 脚本
 * 小女孩风格：清脆、欢快、高频为主
 * 输出到 assets/sounds/ 目录
 *
 * 依赖：pip install numpy scipy pydub
 * 如果没有 ffmpeg，输出 WAV 格式（浏览器同样支持）
 */

const fs = require('fs');
const path = require('path');

// 简单的 WAV 生成器（纯 JS，无依赖）
function generateTone(freq, duration, sampleRate = 44100) {
  const samples = Math.floor(sampleRate * duration);
  const buffer = Buffer.alloc(44 + samples * 2);
  // WAV header
  buffer.write('RIFF', 0);
  buffer.writeUInt32LE(36 + samples * 2, 4);
  buffer.write('WAVE', 8);
  buffer.write('fmt ', 12);
  buffer.writeUInt32LE(16, 16); // fmt chunk size
  buffer.writeUInt16LE(1, 20);   // PCM
  buffer.writeUInt16LE(1, 22);   // mono
  buffer.writeUInt32LE(sampleRate, 24);
  buffer.writeUInt32LE(sampleRate * 2, 28);
  buffer.writeUInt16LE(2, 32);
  buffer.writeUInt16LE(16, 34);
  buffer.write('data', 36);
  buffer.writeUInt32LE(samples * 2, 40);

  for (let i = 0; i < samples; i++) {
    const t = i / sampleRate;
    // 主音调 + 泛音，模拟清脆童声感
    const val = Math.sin(2 * Math.PI * freq * t) * 0.5
              + Math.sin(2 * Math.PI * freq * 2 * t) * 0.2
              + Math.sin(2 * Math.PI * freq * 3 * t) * 0.1;
    // 包络：淡入淡出
    const env = Math.min(1, t * 20) * Math.min(1, (duration - t) * 10);
    const sample = Math.max(-1, Math.min(1, val * env)) * 32767;
    buffer.writeInt16LE(Math.floor(sample), 44 + i * 2);
  }
  return buffer;
}

function generateChord(freqs, duration, sampleRate = 44100) {
  const samples = Math.floor(sampleRate * duration);
  const buffer = Buffer.alloc(44 + samples * 2);
  buffer.write('RIFF', 0);
  buffer.writeUInt32LE(36 + samples * 2, 4);
  buffer.write('WAVE', 8);
  buffer.write('fmt ', 12);
  buffer.writeUInt32LE(16, 16);
  buffer.writeUInt16LE(1, 20);
  buffer.writeUInt16LE(1, 22);
  buffer.writeUInt32LE(sampleRate, 24);
  buffer.writeUInt32LE(sampleRate * 2, 28);
  buffer.writeUInt16LE(2, 32);
  buffer.writeUInt16LE(16, 34);
  buffer.write('data', 36);
  buffer.writeUInt32LE(samples * 2, 40);

  for (let i = 0; i < samples; i++) {
    const t = i / sampleRate;
    let val = 0;
    freqs.forEach(f => {
      val += Math.sin(2 * Math.PI * f * t);
    });
    val = val / freqs.length * 0.5;
    const env = Math.min(1, t * 15) * Math.min(1, (duration - t) * 8);
    const sample = Math.max(-1, Math.min(1, val * env)) * 32767;
    buffer.writeInt16LE(Math.floor(sample), 44 + i * 2);
  }
  return buffer;
}

const sndDir = path.join(__dirname, 'assets', 'sounds');
if (!fs.existsSync(sndDir)) fs.mkdirSync(sndDir, { recursive: true });

// 1. start.mp3 — 游戏开始：欢快上升音 "叮！"
const startBuf = generateChord([880, 1108, 1320], 0.6);
fs.writeFileSync(path.join(sndDir, 'start.wav'), startBuf);
console.log('✅ start.wav 生成完成');

// 2. spin.mp3 — 转动音：循环感的轻快"咻咻"声
// 用高频短脉冲模拟
function generateSpin(duration = 1.5) {
  const sr = 44100;
  const samples = Math.floor(sr * duration);
  const buffer = Buffer.alloc(44 + samples * 2);
  buffer.write('RIFF', 0); buffer.writeUInt32LE(36 + samples * 2, 4);
  buffer.write('WAVE', 8);
  buffer.write('fmt ', 12); buffer.writeUInt32LE(16, 16);
  buffer.writeUInt16LE(1, 20); buffer.writeUInt16LE(1, 22);
  buffer.writeUInt32LE(sr, 24); buffer.writeUInt32LE(sr * 2, 28);
  buffer.writeUInt16LE(2, 32); buffer.writeUInt16LE(16, 34);
  buffer.write('data', 36); buffer.writeUInt32LE(samples * 2, 40);
  for (let i = 0; i < samples; i++) {
    const t = i / sr;
    // 脉冲序列模拟转动声
    const pulse = Math.sin(2 * Math.PI * 1800 * t) * (Math.sin(2 * Math.PI * 12 * t) > 0 ? 0.3 : 0);
    const env = Math.min(1, t * 5) * Math.min(1, (duration - t) * 3);
    const sample = Math.max(-1, Math.min(1, pulse * env)) * 32767;
    buffer.writeInt16LE(Math.floor(sample), 44 + i * 2);
  }
  return buffer;
}
fs.writeFileSync(path.join(sndDir, 'spin.wav'), generateSpin(2));
console.log('✅ spin.wav 生成完成');

// 3. lock.mp3 — 锁定音：清脆"咔"一声
function generateLock() {
  const sr = 44100;
  const duration = 0.25;
  const samples = Math.floor(sr * duration);
  const buffer = Buffer.alloc(44 + samples * 2);
  buffer.write('RIFF', 0); buffer.writeUInt32LE(36 + samples * 2, 4);
  buffer.write('WAVE', 8);
  buffer.write('fmt ', 12); buffer.writeUInt32LE(16, 16);
  buffer.writeUInt16LE(1, 20); buffer.writeUInt16LE(1, 22);
  buffer.writeUInt32LE(sr, 24); buffer.writeUInt32LE(sr * 2, 28);
  buffer.writeUInt16LE(2, 32); buffer.writeUInt16LE(16, 34);
  buffer.write('data', 36); buffer.writeUInt32LE(samples * 2, 40);
  for (let i = 0; i < samples; i++) {
    const t = i / sr;
    // 短促的金属敲击感
    const val = Math.sin(2 * Math.PI * 1200 * t) * Math.exp(-t * 30)
              + Math.sin(2 * Math.PI * 2400 * t) * 0.5 * Math.exp(-t * 40);
    const sample = Math.max(-1, Math.min(1, val)) * 32767;
    buffer.writeInt16LE(Math.floor(sample), 44 + i * 2);
  }
  return buffer;
}
fs.writeFileSync(path.join(sndDir, 'lock.wav'), generateLock());
console.log('✅ lock.wav 生成完成');

// 4. win.mp3 — 中奖音：欢快上升和弦 🎉
function generateWin() {
  const sr = 44100;
  const duration = 1.2;
  const samples = Math.floor(sr * duration);
  const buffer = Buffer.alloc(44 + samples * 2);
  buffer.write('RIFF', 0); buffer.writeUInt32LE(36 + samples * 2, 4);
  buffer.write('WAVE', 8);
  buffer.write('fmt ', 12); buffer.writeUInt32LE(16, 16);
  buffer.writeUInt16LE(1, 20); buffer.writeUInt16LE(1, 22);
  buffer.writeUInt32LE(sr, 24); buffer.writeUInt32LE(sr * 2, 28);
  buffer.writeUInt16LE(2, 32); buffer.writeUInt16LE(16, 34);
  buffer.write('data', 36); buffer.writeUInt32LE(samples * 2, 40);
  // 三段式和弦：C-E-G -> E-G-B -> G-B-D (欢快上升)
  const chords = [
    [523.25, 659.25, 783.99],
    [659.25, 783.99, 987.77],
    [783.99, 987.77, 1174.66]
  ];
  for (let i = 0; i < samples; i++) {
    const t = i / sr;
    const seg = Math.floor(t / 0.4);
    const chord = chords[Math.min(seg, 2)];
    let val = 0;
    chord.forEach(f => { val += Math.sin(2 * Math.PI * f * t); });
    val = val / chord.length * 0.5;
    const env = Math.min(1, t * 10) * Math.min(1, (duration - t) * 5);
    // 添加"叮"的高频闪亮感
    const sparkle = Math.sin(2 * Math.PI * 3000 * t) * 0.15 * Math.min(1, (duration - t) * 8);
    const sample = Math.max(-1, Math.min(1, (val + sparkle) * env)) * 32767;
    buffer.writeInt16LE(Math.floor(sample), 44 + i * 2);
  }
  return buffer;
}
fs.writeFileSync(path.join(sndDir, 'win.wav'), generateWin());
console.log('✅ win.wav 生成完成');

console.log('\n🎉 所有音效生成完成！文件在', sndDir);
console.log('⚠️  当前为 WAV 格式，如需 MP3 请安装 ffmpeg 后运行转换');
