const DEFAULT_ALARM_THRESHOLD = 300;

function isAlarmActive(reading, threshold = DEFAULT_ALARM_THRESHOLD) {
  return reading >= threshold;
}

module.exports = { DEFAULT_ALARM_THRESHOLD, isAlarmActive };
